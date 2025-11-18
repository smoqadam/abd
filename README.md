# Audiobook Scraper & Downloader

A Symfony web application that scrapes audiobook listings from multiple sites and downloads them in the background.

## Features

- **Multi-site scraping**: Scrapes audiobooks from 7 different sites
- **Database storage**: Stores books in SQLite database
- **Pagination**: Display books with pagination (50 per page) to prevent browser crashes
- **Background downloads**: Downloads audiobooks asynchronously using Symfony Messenger
- **Docker support**: Fully containerized with Docker and Docker Compose
- **Configurable storage**: Download directory configurable via environment variables
- **Auto-deployment**: GitHub Actions workflow for building and publishing to GHCR

## Sites Scraped

1. goldenaudiobook.net
2. hdaudiobooks.net
3. hotaudiobooks.com
4. appaudiobooks.net
5. bookaudiobook.net
6. fulllengthaudiobooks.net
7. bigaudiobooks.net

## Quick Start (Docker - Recommended)

### Using Docker Compose

1. **Clone the repository:**
```bash
git clone https://github.com/YOUR_USERNAME/audiobookscraperdownloader.git
cd audiobookscraperdownloader
```

2. **Start the application:**
```bash
docker compose up -d
```

3. **Access the application:**
   - Open your browser and go to `http://localhost:8080`

That's it! The application is now running with:
- Nginx web server
- PHP-FPM
- 2 background workers processing downloads
- Persistent volumes for downloads and database

### Using Pre-built Image from GHCR

```bash
# Pull the latest image
docker pull ghcr.io/YOUR_USERNAME/audiobookscraperdownloader:latest

# Run with Docker Compose
docker compose up -d
```

### Configuration

Create a `.env.local` file to override default settings:

```bash
# Port to expose the application
HTTP_PORT=8080

# Secret key for Symfony (generate with: openssl rand -base64 32)
APP_SECRET=your-secret-key-here

# Download directory (inside container)
DOWNLOAD_DIR=/app/downloads
```

### Accessing Downloads

Downloads are stored in a Docker volume. To access them:

```bash
# Copy downloads to your host machine
docker cp audiobook-scraper:/app/downloads ./downloads

# Or mount a local directory (add to docker-compose.yml):
# volumes:
#   - ./downloads:/app/downloads
```

### Viewing Logs

```bash
# All logs
docker compose logs -f

# Web server logs
docker compose logs -f app

# Worker logs
docker compose exec app supervisorctl tail -f messenger:messenger_00
```

### Stopping the Application

```bash
# Stop containers
docker compose down

# Stop and remove volumes (WARNING: deletes all data)
docker compose down -v
```

---

## Local Development Setup

### Prerequisites

- PHP 8.3+
- Composer
- ChromeDriver (for web scraping)

### Installation

1. **Install dependencies:**
```bash
composer install
```

2. **Configure environment:**
```bash
cp .env .env.local
# Edit .env.local with your settings
```

3. **Create database:**
```bash
php bin/console doctrine:migrations:migrate
```

4. **Setup messenger transports:**
```bash
php bin/console messenger:setup-transports
```

5. **Install ChromeDriver for Panther (required for web scraping):**

**macOS (using Homebrew):**
```bash
brew install chromedriver
```

**Or use the package manager approach:**
```bash
composer require --dev dbrekelmans/bdi
vendor/bin/bdi detect drivers
```

6. **Start the Symfony development server:**
```bash
symfony server:start
```

Or use PHP's built-in server:
```bash
php -S localhost:8000 -t public
```

7. **Start the background worker (in a separate terminal):**
```bash
php bin/console messenger:consume async -vv
```

## Usage

### Web Interface

1. **Visit the application:**
   - Docker: `http://localhost:8080`
   - Local dev: `http://localhost:8000`

2. **Scrape audiobooks:**
   - Click "Refresh Books" to scrape all sites and populate the database
   - This will scrape up to 10 pages per site (configurable)
   - Scraping happens in real-time and may take a few minutes

3. **Browse audiobooks:**
   - Books are displayed in a grid with pagination (50 per page)
   - Navigate between pages using the pagination controls

4. **Download audiobooks:**
   - Click "Download" on any book to queue it for download
   - Downloads happen in the background (no need to wait)
   - You'll see a confirmation message and can continue browsing
   - Files are saved to `DOWNLOAD_DIR/{book-title}/` (default: `/app/downloads/` in Docker)

### Command Line (for cron jobs)

Run the scraper manually:
```bash
php bin/console app:scrape-audiobooks
```

Set up a cron job to run automatically (e.g., every day at 2 AM):
```bash
# Edit crontab
crontab -e

# Add this line (adjust path to your project):
0 2 * * * cd /path/to/audiobookscraperdownloader && php bin/console app:scrape-audiobooks >> /var/log/audiobook-scraper.log 2>&1
```

Example cron schedules:
- `0 2 * * *` - Every day at 2 AM
- `0 */6 * * *` - Every 6 hours
- `0 0 * * 0` - Every Sunday at midnight
- `*/30 * * * *` - Every 30 minutes

## How It Works

### Scraping
- Each site has its own scraper class in `src/Service/Scraper/`
- Scrapers use Symfony Panther (Chrome headless browser) to scrape pages
- **Pagination support**: Automatically follows "next page" links up to 10 pages per site
- Book listings are extracted using CSS selectors
- Books are stored in SQLite database at `var/data.db`
- Duplicate detection prevents re-scraping existing books

### Background Downloads (Symfony Messenger)
- When you click download, a message is dispatched to a queue
- The user gets an immediate confirmation and can continue browsing
- Background workers consume messages from the queue
- Each worker:
  1. Fetches the book details from the database
  2. Visits the book's detail page with the appropriate scraper
  3. Extracts all `<audio>` tag URLs from the page
  4. Downloads the cover image and all audio files
  5. Saves everything to `DOWNLOAD_DIR/{book-title}/`
- Multiple downloads can happen in parallel (2 workers by default in Docker)
- Failed downloads are automatically retried and moved to a failed queue if they continue to fail

## File Structure

```
├── .github/workflows/
│   └── docker-publish.yml           - GitHub Actions for Docker build & push
├── config/
│   └── packages/
│       ├── doctrine.yaml            - Database configuration
│       └── messenger.yaml           - Message queue configuration
├── migrations/                      - Database migrations
├── public/                          - Web root
├── src/
│   ├── Command/
│   │   └── ScrapeAudiobooksCommand.php  - CLI command for cron jobs
│   ├── Controller/
│   │   ├── HomeController.php           - Lists books with pagination
│   │   ├── ScraperController.php        - Runs all scrapers (web)
│   │   └── DownloadController.php       - Dispatches download messages
│   ├── Entity/
│   │   └── Book.php                     - Book database entity
│   ├── Message/
│   │   └── DownloadBookMessage.php      - Download message class
│   ├── MessageHandler/
│   │   └── DownloadBookMessageHandler.php - Processes downloads in background
│   ├── Repository/
│   │   └── BookRepository.php           - Book database queries
│   └── Service/Scraper/
│       ├── ScraperInterface.php
│       ├── AbstractScraper.php
│       ├── GoldenAudiobookScraper.php
│       ├── HdAudiobooksScraper.php
│       ├── HotAudiobooksScraper.php
│       ├── AppAudiobooksScraper.php
│       ├── BookAudiobookScraper.php
│       ├── FullLengthAudiobooksScraper.php
│       └── BigAudiobooksScraper.php
├── templates/
│   ├── base.html.twig               - Base template with styles
│   └── home/
│       └── index.html.twig          - Main page with pagination
├── Dockerfile                       - Multi-stage production Dockerfile
├── docker-compose.yml               - Docker Compose configuration
└── .dockerignore                    - Docker build exclusions
```

## Routes

- `GET /?page={n}` - Show all books with pagination
- `GET /scrape` - Run scrapers for all sites
- `GET /download/{id}` - Queue a book for background download

## Environment Variables

| Variable | Description | Default |
|----------|-------------|---------|
| `APP_ENV` | Application environment (dev/prod) | `prod` |
| `APP_SECRET` | Symfony secret key | Random |
| `DATABASE_URL` | Database connection URL | `sqlite:///%kernel.project_dir%/var/data.db` |
| `MESSENGER_TRANSPORT_DSN` | Messenger transport DSN | `doctrine://default?auto_setup=1` |
| `DOWNLOAD_DIR` | Directory for downloaded audiobooks | `/app/downloads` |
| `HTTP_PORT` | Port to expose (Docker only) | `8080` |

## GitHub Actions & GHCR

The repository includes a GitHub Actions workflow that automatically:
- Builds Docker images on push to `main` or tags
- Pushes images to GitHub Container Registry (GHCR)
- Supports multi-platform builds (amd64, arm64)
- Tags images appropriately (latest, version, sha)

### Setup Instructions:

1. **Enable GitHub Actions** in your repository settings

2. **Configure package visibility:**
   - Go to your repository → Packages
   - Find the `audiobookscraperdownloader` package
   - Change visibility to Public (if desired)

3. **Automatic builds trigger on:**
   - Push to `main` branch → `latest` tag
   - Push to `develop` branch → `develop` tag
   - Create release/tag (v1.0.0) → versioned tags

4. **Manual trigger:**
   - Go to Actions → Docker Build and Push → Run workflow

### Using Published Images:

```bash
# Pull latest image
docker pull ghcr.io/YOUR_USERNAME/audiobookscraperdownloader:latest

# Pull specific version
docker pull ghcr.io/YOUR_USERNAME/audiobookscraperdownloader:v1.0.0

# Run with docker compose
docker compose up -d
```

## Production Deployment

### Docker (Recommended)

1. **Clone and configure:**
```bash
git clone https://github.com/YOUR_USERNAME/audiobookscraperdownloader.git
cd audiobookscraperdownloader
cp .env .env.local
# Edit .env.local with production settings
```

2. **Generate secret:**
```bash
echo "APP_SECRET=$(openssl rand -base64 32)" >> .env.local
```

3. **Start services:**
```bash
docker compose up -d
```

4. **Setup reverse proxy (optional):**
```nginx
# Nginx configuration
server {
    listen 80;
    server_name audiobooks.example.com;

    location / {
        proxy_pass http://localhost:8080;
        proxy_set_header Host $host;
        proxy_set_header X-Real-IP $remote_addr;
        proxy_set_header X-Forwarded-For $proxy_add_x_forwarded_for;
        proxy_set_header X-Forwarded-Proto $scheme;
    }
}
```

### Monitoring Workers

```bash
# Check worker status
docker compose exec app supervisorctl status

# View worker logs
docker compose exec app supervisorctl tail -f messenger:messenger_00

# Restart workers
docker compose exec app supervisorctl restart messenger:*
```

## Notes

- Scraping may take some time depending on site response times
- **Pagination**: Each site scrapes up to 10 pages automatically (configurable in `AbstractScraper::$maxPages`)
- Each page has a 1-second delay to avoid overwhelming servers
- Some sites may be temporarily unavailable
- Downloads happen in background and don't block the UI
- The scrapers use generic CSS selectors - you may need to adjust them based on actual site structure
- In Docker, 2 workers process downloads in parallel by default

## Troubleshooting

### Docker Issues

**Container won't start:**
```bash
# Check logs
docker compose logs -f

# Rebuild image
docker compose build --no-cache
docker compose up -d
```

**Database locked errors:**
```bash
# Stop all containers
docker compose down

# Remove volumes and restart
docker compose down -v
docker compose up -d
```

**Permission errors:**
```bash
# Fix permissions inside container
docker compose exec app chown -R www-data:www-data /app/var /app/downloads
```

### Application Issues

**Error: "Could not find ChromeDriver"** (Local dev)
- Make sure ChromeDriver is installed (see Installation step 5)

**Error: "No audio files found"**
- The site's HTML structure may have changed
- Check the scraper's CSS selectors in `src/Service/Scraper/`

**Books not appearing after scraping:**
- Check that the database exists: `docker compose exec app ls /app/var/data.db`
- Clear cache: `docker compose exec app php bin/console cache:clear`

**Downloads not processing:**
- Check worker status: `docker compose exec app supervisorctl status`
- View worker logs: `docker compose exec app supervisorctl tail -f messenger:messenger_00`
- Restart workers: `docker compose exec app supervisorctl restart messenger:*`

**Firefox crashes when opening homepage:**
- This should be fixed with pagination (50 books per page)
- If issues persist, reduce items per page in `src/Controller/HomeController.php:17`

## Contributing

1. Fork the repository
2. Create a feature branch
3. Make your changes
4. Submit a pull request

## License

This project is for educational purposes only. Please respect the terms of service of the websites being scraped.
