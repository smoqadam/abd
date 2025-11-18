<?php

namespace App\MessageHandler;

use App\Message\DownloadBookMessage;
use App\Repository\BookRepository;
use App\Service\Scraper\GoldenAudiobookScraper;
use App\Service\Scraper\HdAudiobooksScraper;
use App\Service\Scraper\HotAudiobooksScraper;
use App\Service\Scraper\AppAudiobooksScraper;
use App\Service\Scraper\BookAudiobookScraper;
use App\Service\Scraper\FullLengthAudiobooksScraper;
use App\Service\Scraper\BigAudiobooksScraper;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\Messenger\Attribute\AsMessageHandler;

#[AsMessageHandler]
class DownloadBookMessageHandler
{
    public function __construct(
        private readonly BookRepository $bookRepository,
        #[Autowire('%env(DOWNLOAD_DIR)%')]
        private readonly string $downloadDir
    ) {
    }

    public function __invoke(DownloadBookMessage $message): void
    {
        $book = $this->bookRepository->find($message->getBookId());

        if (!$book) {
            return;
        }

        // Get the appropriate scraper for the site
        $scraper = $this->getScraperForSite($book->getSourceSite());

        if (!$scraper) {
            return;
        }

        try {
            // Scrape book page for audio URLs
            $audioUrls = $scraper->scrapeBookPage($book->getBookUrl());

            if (empty($audioUrls)) {
                return;
            }

            // Create download folder
            if (!is_dir($this->downloadDir)) {
                mkdir($this->downloadDir, 0777, true);
            }

            $bookFolder = $this->downloadDir . '/' . $this->sanitize($book->getTitle());
            if (!is_dir($bookFolder)) {
                mkdir($bookFolder, 0777, true);
            }

            // Download cover
            if ($book->getCoverUrl()) {
                try {
                    $coverContent = file_get_contents($book->getCoverUrl());
                    if ($coverContent) {
                        file_put_contents($bookFolder . '/cover.jpg', $coverContent);
                    }
                } catch (\Exception $e) {
                    // Continue if cover download fails
                }
            }

            // Download audio files
            foreach ($audioUrls as $i => $url) {
                try {
                    $audioContent = file_get_contents($url);
                    if ($audioContent) {
                        $extension = $this->getExtensionFromUrl($url);
                        file_put_contents(
                            $bookFolder . '/chapter_' . ($i + 1) . '.' . $extension,
                            $audioContent
                        );
                    }
                } catch (\Exception $e) {
                    // Continue with next file if one fails
                }
            }
        } catch (\Exception $e) {
            // Log error or handle as needed
        }
    }

    private function getScraperForSite(string $siteName)
    {
        return match ($siteName) {
            'goldenaudiobook.net' => new GoldenAudiobookScraper(),
            'hdaudiobooks.net' => new HdAudiobooksScraper(),
            'hotaudiobooks.com' => new HotAudiobooksScraper(),
            'appaudiobooks.net' => new AppAudiobooksScraper(),
            'bookaudiobook.net' => new BookAudiobookScraper(),
            'fulllengthaudiobooks.net' => new FullLengthAudiobooksScraper(),
            'bigaudiobooks.net' => new BigAudiobooksScraper(),
            default => null,
        };
    }

    private function sanitize(string $filename): string
    {
        $filename = preg_replace('/[^a-zA-Z0-9-_\s]/', '', $filename);
        $filename = preg_replace('/\s+/', '_', $filename);
        return trim($filename, '_');
    }

    private function getExtensionFromUrl(string $url): string
    {
        if (str_contains($url, '.mp3')) {
            return 'mp3';
        } elseif (str_contains($url, '.m4a')) {
            return 'm4a';
        } elseif (str_contains($url, '.m4b')) {
            return 'm4b';
        }
        return 'mp3'; // default
    }
}
