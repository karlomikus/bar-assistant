<?php

declare(strict_types=1);

namespace Tests\Feature\Http;

class FakeInternalHttpStream
{
    public const string RESPONSE = 'internal-only-secret';

    /** @var list<string> */
    public static array $requests = [];

    public mixed $context;

    private int $offset = 0;

    public function stream_open(string $path, string $mode, int $options, ?string &$openedPath): bool
    {
        self::$requests[] = $path;

        return true;
    }

    public function stream_read(int $count): string
    {
        $data = substr(self::RESPONSE, $this->offset, $count);
        $this->offset += strlen($data);

        return $data;
    }

    public function stream_eof(): bool
    {
        return $this->offset >= strlen(self::RESPONSE);
    }

    /** @return array<mixed> */
    public function stream_stat(): array
    {
        return [];
    }
}
