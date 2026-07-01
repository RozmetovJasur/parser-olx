<?php

declare(strict_types=1);

namespace App\Console;

use App\Model\ParseRun;
use App\Repository\ListingRepository;
use App\Source\SourceRegistry;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Input\InputOption;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Style\SymfonyStyle;
use Throwable;

#[AsCommand(name: 'parse', description: 'Manba (olx/uybor/realt24) kategoriyasidan e\'lonlarni parse qiladi va yangi versiya saqlaydi')]
class ParseCommand extends Command
{
    public function __construct(
        private readonly SourceRegistry $sources,
        private readonly ListingRepository $repository,
        private readonly int $defaultPages = 1,
        private readonly float $defaultDelay = 1.5,
    ) {
        parent::__construct();
    }

    protected function configure(): void
    {
        $this
            ->addOption('url', null, InputOption::VALUE_REQUIRED, 'Kategoriya/qidiruv URL (olx.uz, uybor.uz yoki realt24.uz)')
            ->addOption('source', null, InputOption::VALUE_REQUIRED, 'Manbani majburlash (olx/uybor/realt24); odatda URL\'dan aniqlanadi')
            ->addOption('pages', null, InputOption::VALUE_REQUIRED, 'Nechta sahifa aylanilsin', (string) $this->defaultPages)
            ->addOption('limit', null, InputOption::VALUE_REQUIRED, 'Maksimal e\'lon soni (ixtiyoriy)')
            ->addOption('delay', null, InputOption::VALUE_REQUIRED, 'So\'rovlar orasidagi pauza (soniya)', (string) $this->defaultDelay);
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $io = new SymfonyStyle($input, $output);

        $url = (string) $input->getOption('url');
        if ($url === '' || !filter_var($url, FILTER_VALIDATE_URL)) {
            $io->error('--url majburiy va to\'g\'ri URL bo\'lishi kerak.');
            return Command::FAILURE;
        }

        $sourceKey = $input->getOption('source');
        $source = $sourceKey !== null ? $this->sources->get((string) $sourceKey) : null;
        $source ??= $this->resolveSource($url, $io);
        if ($source === null) {
            return Command::FAILURE;
        }

        $pages = max(1, (int) $input->getOption('pages'));
        $limit = $input->getOption('limit') !== null ? max(1, (int) $input->getOption('limit')) : null;
        $delay = (float) $input->getOption('delay');

        $run = ParseRun::create([
            'version' => ParseRun::nextVersion(),
            'source' => $source->key(),
            'category_url' => $url,
            'params' => ['pages' => $pages, 'limit' => $limit, 'delay' => $delay],
            'status' => ParseRun::STATUS_RUNNING,
            'started_at' => date('Y-m-d H:i:sP'),
        ]);

        $io->title(sprintf('Parse boshlandi — %s · versiya v%d', $source->label(), $run->version));
        $io->writeln(sprintf('Manba: <info>%s</info> · Kategoriya: <info>%s</info>', $source->key(), $url));

        $total = 0;
        $errors = 0;

        try {
            for ($page = 1; $page <= $pages; $page++) {
                $remaining = $limit !== null ? $limit - $total : null;
                if ($remaining !== null && $remaining <= 0) {
                    break;
                }

                $io->section(sprintf('[%d/%d] sahifa', $page, $pages));

                try {
                    $items = $source->fetchPage($url, $page, $delay, $remaining);
                } catch (Throwable $e) {
                    $io->warning('Sahifa olinmadi: ' . $e->getMessage());
                    $errors++;
                    continue;
                }

                if ($items === []) {
                    $io->writeln('<comment>E\'lon topilmadi — to\'xtatildi.</comment>');
                    break;
                }
                $io->writeln(sprintf('%d ta e\'lon', count($items)));

                foreach ($items as $item) {
                    try {
                        $item->source = $source->key();
                        $this->repository->saveListing($run->id, $item);
                        $total++;
                        $io->writeln(sprintf(
                            '  → <info>%s</info>%s',
                            $this->shorten($item->title),
                            $item->seller?->activeCount !== null ? ' (sotuvchi: ' . $item->seller->activeCount . ')' : ''
                        ));
                    } catch (Throwable $e) {
                        $errors++;
                        $io->writeln('  <error>✗ ' . $this->shorten($item->url) . ' — ' . $e->getMessage() . '</error>');
                    }
                }
            }

            $run->update([
                'status' => ParseRun::STATUS_COMPLETED,
                'total_count' => $total,
                'error_count' => $errors,
                'finished_at' => date('Y-m-d H:i:sP'),
            ]);
        } catch (Throwable $e) {
            $run->update([
                'status' => ParseRun::STATUS_FAILED,
                'total_count' => $total,
                'error_count' => $errors,
                'finished_at' => date('Y-m-d H:i:sP'),
            ]);
            $io->error('Parse to\'xtadi: ' . $e->getMessage());
            return Command::FAILURE;
        }

        $io->success(sprintf('%s v%d yaratildi: %d ta e\'lon, %d xato', $source->label(), $run->version, $total, $errors));
        return Command::SUCCESS;
    }

    private function resolveSource(string $url, SymfonyStyle $io): ?\App\Source\ListingSource
    {
        try {
            return $this->sources->resolve($url);
        } catch (Throwable $e) {
            $io->error($e->getMessage());
            return null;
        }
    }

    private function shorten(string $text, int $len = 60): string
    {
        return mb_strlen($text) > $len ? mb_substr($text, 0, $len) . '…' : $text;
    }
}
