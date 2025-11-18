# Audiobook Scraper & Downloader

Scrapes audiobooks from 7 sites and downloads them in the background.

## Quick Start

```bash
curl -O https://raw.githubusercontent.com/YOUR_USERNAME/audiobookscraperdownloader/main/docker-compose.standalone.yml
docker compose -f docker-compose.standalone.yml up -d
```

Open `http://localhost:8080`

## Usage

1. Click **"Scrape New Books"** - Scrapes 10 pages per site (incremental)
2. Click **"Download"** on any book - Downloads in background
3. Files saved to Docker volume `audiobook-downloads`

## Configuration

Create `.env` file:

```bash
HTTP_PORT=8080
APP_SECRET=your-secret-key
GITHUB_REPOSITORY=YOUR_USERNAME/audiobookscraperdownloader
```

## Access Downloads

```bash
# Copy downloads from container
docker cp audiobook-scraper:/app/downloads ./downloads

# Or mount local directory (edit docker-compose.standalone.yml):
volumes:
  - ./downloads:/app/downloads
```

## Sites Scraped

- goldenaudiobook.net
- hdaudiobooks.net
- hotaudiobooks.com
- appaudiobooks.net
- bookaudiobook.net
- fulllengthaudiobooks.net
- bigaudiobooks.net

## Commands

```bash
# View logs
docker compose -f docker-compose.standalone.yml logs -f

# Stop
docker compose -f docker-compose.standalone.yml down

# Update image
docker pull ghcr.io/YOUR_USERNAME/audiobookscraperdownloader:latest
docker compose -f docker-compose.standalone.yml up -d
```

## Features

- **Incremental scraping**: Only scrapes new pages, not everything
- **Background downloads**: Downloads don't block the UI
- **Pagination**: 50 books per page
- **Auto-retry**: Failed downloads retry automatically

## Environment Variables

| Variable | Default | Description |
|----------|---------|-------------|
| `HTTP_PORT` | 8080 | Port to expose |
| `DOWNLOAD_DIR` | /app/downloads | Where audiobooks are saved |
| `APP_SECRET` | change-me | Symfony secret key |

## License

Educational purposes only.
