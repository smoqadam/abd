<?php

namespace App\Message;

class DownloadBookMessage
{
    public function __construct(
        private readonly int $bookId
    ) {
    }

    public function getBookId(): int
    {
        return $this->bookId;
    }
}
