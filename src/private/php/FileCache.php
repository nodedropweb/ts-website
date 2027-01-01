<?php

namespace Wruczek\TSWebsite;

/**
 * Keeps data in one file per name, for a limited time. Replaces wruczek/php-file-cache, which wrote into the file
 * while others read it, and threw away what others had stored in the meantime.
 *
 * A new version of the file is written next to the old one and then takes its place, so readers always get a
 * complete file. Writers wait for each other and start from what is in the file at that moment.
 * A cache that cannot be read or written is never an error, the data is simply fetched again.
 */
class FileCache {

    // stops the file from being read through the web server
    private const FIRST_LINE = '<?php die("Access denied") ?>' . "\n";

    private string $path;
    private array $entries;

    public function __construct(string $directory, string $name = "defaultcache") {
        $this->path = rtrim($directory, "/") . "/" . md5($name) . ".cache.php";
        $this->entries = $this->read();
    }

    public function store(string $key, mixed $data, int $seconds = 60): static {
        $entry = ["time" => time(), "expire" => $seconds, "data" => $data, "permanent" => false];

        $this->change(static function (array $entries) use ($key, $entry): array {
            $entries[$key] = $entry;
            return $entries;
        });

        // also when the file could not be written, this request goes on with the new data
        $this->entries[$key] = $entry;
        return $this;
    }

    /**
     * @param $meta bool true returns the time and the number of seconds as well
     * @return mixed null when there is nothing or it has expired
     */
    public function retrieve(string $key, bool $meta = false): mixed {
        $entry = $this->entries[$key] ?? null;

        if ($entry === null || self::isExpired($entry)) {
            return null;
        }

        return $meta ? $entry : $entry["data"];
    }

    /** Returns the stored data, and fetches it with $callback first when there is none or it has expired */
    public function refreshIfExpired(string $key, callable $callback, int $seconds = 60, bool $meta = false): mixed {
        if (isset($this->entries[$key]) && !self::isExpired($this->entries[$key])) {
            return $this->retrieve($key, $meta);
        }

        $this->store($key, $callback(), $seconds);
        return $meta ? $this->entries[$key] : $this->entries[$key]["data"];
    }

    public function eraseKey(string $key): void {
        $this->change(static function (array $entries) use ($key): array {
            unset($entries[$key]);
            return $entries;
        });
        unset($this->entries[$key]);
    }

    public function clearCache(): void {
        $this->change(static fn(): array => []);
        $this->entries = [];
    }

    private static function isExpired(array $entry): bool {
        return time() - $entry["time"] >= $entry["expire"];
    }

    private function read(): array {
        $content = @file_get_contents($this->path);

        if ($content === false || !str_starts_with($content, "<?php")) {
            return [];
        }

        $entries = @unserialize(substr($content, strpos($content, "\n") + 1));

        // the old library also kept a checksum in here
        return is_array($entries) ? array_filter($entries, static fn($entry) => is_array($entry) && isset($entry["time"], $entry["expire"])) : [];
    }

    private function change(callable $change): void {
        if (!is_dir(dirname($this->path))) {
            @mkdir(dirname($this->path), 0777, true);
        }

        $lock = @fopen("$this->path.lock", "c");
        if ($lock !== false) flock($lock, LOCK_EX);

        try {
            $this->entries = array_filter($change($this->read()), static fn(array $entry) => !self::isExpired($entry));

            // ends in .php as well, so it is just as unreadable through the web server
            $new = $this->path . "." . getmypid() . "." . bin2hex(random_bytes(4)) . ".php";
            $content = self::FIRST_LINE . serialize($this->entries);

            if (@file_put_contents($new, $content) !== strlen($content) || !@rename($new, $this->path)) {
                @unlink($new);
                trigger_error("Cannot write the cache file $this->path", E_USER_WARNING);
            }
        } finally {
            if ($lock !== false) fclose($lock); // gives the lock back
        }
    }

}
