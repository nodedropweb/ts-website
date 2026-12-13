<?php

namespace Wruczek\TSWebsite;

/**
 * Draws the pictures of the TeamSpeak channels:
 *  img/channel-banners/<name>.jpg         banner for TeamSpeak 5/6 and the channel info (960x240)
 *  img/channel-banners/<name>-cover.jpg   small cover inside the channel description (200x300)
 *  img/channel-banners/viewer/<name>.jpg  slim strip behind the channel row of the viewer (900x60)
 */
class ChannelArt {

    private const DARK = [16, 13, 30];

    private string $bold;
    private string $medium;
    private string $icons;
    private string $out;

    public function __construct() {
        $this->bold = __BASE_DIR . "/lib/fonts/saira/saira-semi-condensed-700.woff2";
        $this->medium = __BASE_DIR . "/lib/fonts/saira/saira-semi-condensed-500.woff2";
        $this->icons = __BASE_DIR . "/lib/font-awesome/5.15.3/webfonts/fa-solid-900.ttf";
        $this->out = __BASE_DIR . "/img/channel-banners";
    }

    /**
     * Banner, cover and strip of a game. A wide title picture fills the whole width, an upright
     * cover is placed on the right, and without any picture the accent color and a gamepad are used.
     */
    public function game(array $game): void {
        $slug = basename($game['slug']);
        $hero = $this->load(GameStore::i()->getHeroImage($game));
        $cover = $this->load((string) $game['cover']);
        $color = sscanf((string) $game['accent'], '#%2x%2x%2x');
        $wide = $hero !== null && imagesx($hero) >= 2 * imagesy($hero);

        // banner
        $img = $this->glow(960, 240, $color);
        if ($wide) {
            $this->fill($img, $hero, 0, 0, 960, 240, .4);
        } else if ($cover !== null) {
            $this->fill($img, $cover, 760, 0, 200, 240, .25);
        } else {
            $this->icon($img, 0xf11b, 96, 0, 750, 168);
        }
        for ($y = 60; $y < 240; $y++) {
            $alpha = 127 - (int) (112 * min(1, ($y - 60) / 130));
            imageline($img, 0, $y, !$wide && $cover !== null ? 759 : 959, $y, imagecolorallocatealpha($img, ...[...self::DARK, $alpha]));
        }
        $this->text($img, 40, 32, 180, 710, $this->bold, (string) $game['title'], [255, 255, 255]);
        $this->text($img, 20, 34, 218, 710, $this->medium, (string) $game['tagline'], [215, 208, 235]);
        imagefilledrectangle($img, 0, 0, 7, 239, imagecolorallocate($img, 124, 92, 255));
        $this->save($img, "$slug.jpg");

        // cover for the description, TeamSpeak 3 shows pictures at full size
        $coverFile = "{$this->out}/$slug-cover.jpg";
        if ($cover !== null) {
            $img = imagecreatetruecolor(200, 300);
            $this->fill($img, $cover, 0, 0, 200, 300, .5);
            $this->save($img, "$slug-cover.jpg");
        } else if (is_file($coverFile)) {
            unlink($coverFile);
        }

        // strip: dark on the left, where the channel name stands
        $img = imagecreatetruecolor(900, 60);
        imagefill($img, 0, 0, imagecolorallocate($img, ...self::DARK));
        if ($wide) {
            $this->fill($img, $hero, 300, 0, 600, 60, .32);
            for ($x = 300; $x < 900; $x++) {
                $alpha = (int) (127 * min(1, ($x - 300) / 330));
                imageline($img, $x, 0, $x, 59, imagecolorallocatealpha($img, ...[...self::DARK, $alpha]));
            }
            $this->save($img, "viewer/$slug.jpg");
        } else {
            $this->strip($slug, 0xf11b, $color);
        }
    }

    /** Banner of a channel which is not a game: title, subtitle and an icon on a colored glow */
    public function area(string $name, string $title, string $subtitle, int $icon, array $color, bool $withStrip = true): void {
        $img = $this->glow(960, 240, $color);
        $grid = imagecolorallocatealpha($img, 255, 255, 255, 122);
        for ($x = 0; $x < 960; $x += 40) imageline($img, $x, 0, $x, 239, $grid);
        for ($y = 0; $y < 240; $y += 40) imageline($img, 0, $y, 959, $y, $grid);
        $this->icon($img, $icon, 96, 0, 760, 168);
        $this->text($img, 44, 40, 124, 700, $this->bold, $title, [255, 255, 255]);
        $this->text($img, 21, 43, 172, 700, $this->medium, $subtitle, [215, 208, 235]);
        imagefilledrectangle($img, 0, 0, 7, 239, imagecolorallocate($img, 124, 92, 255));
        $this->save($img, "$name.jpg");

        if ($withStrip) {
            $this->strip($name, $icon, $color);
        }
    }

    private function strip(string $name, int $icon, array $color): void {
        $img = imagecreatetruecolor(900, 60);
        for ($x = 0; $x < 900; $x++) {
            $t = max(0, ($x - 200) / 700) ** 1.4;
            $rgb = array_map(fn(int $dark, int $light) => (int) ($dark + ($light * 1.2 - $dark) * $t), self::DARK, $color);
            imageline($img, $x, 0, $x, 59, imagecolorallocate($img, ...array_map(fn(int $v) => min(255, $v), $rgb)));
        }
        $this->icon($img, $icon, 30, -10, 690, 45);
        $this->save($img, "viewer/$name.jpg");
    }

    /** Dark picture with a glow of the given color from the top right */
    private function glow(int $width, int $height, array $color): \GdImage {
        $img = imagecreatetruecolor($width, $height);
        [$r, $g, $b] = self::DARK;
        for ($y = 0; $y < $height; $y++) {
            for ($x = 0; $x < $width; $x++) {
                $glow = max(0, 1 - hypot($x - $width * .85, ($y + 40) * 2) / 620) ** 1.3;
                imagesetpixel($img, $x, $y, ((int) ($r + ($color[0] - $r) * $glow) << 16)
                    | ((int) ($g + ($color[1] - $g) * $glow) << 8) | (int) ($b + ($color[2] - $b) * $glow));
            }
        }
        return $img;
    }

    /** Fills a rectangle with the source picture, cutting what does not fit. $focus: 0 = top, 1 = bottom */
    private function fill(\GdImage $target, \GdImage $source, int $x, int $y, int $width, int $height, float $focus): void {
        $scale = max($width / imagesx($source), $height / imagesy($source));
        $cutWidth = (int) round($width / $scale);
        $cutHeight = (int) round($height / $scale);
        imagecopyresampled($target, $source, $x, $y, (int) ((imagesx($source) - $cutWidth) / 2),
            (int) ((imagesy($source) - $cutHeight) * $focus), $width, $height, $cutWidth, $cutHeight);
    }

    /** Writes a text, smaller if it would be wider than $maxWidth */
    private function text(\GdImage $img, float $size, int $x, int $y, int $maxWidth, string $font, string $text, array $color): void {
        if ($text === '') return;

        $box = imagettfbbox($size, 0, $font, $text);
        $size *= min(1, $maxWidth / max(1, $box[2] - $box[0]));
        // imagettftext reads HTML entities, so the "&" of a title must not start one
        imagettftext($img, $size, 0, $x, $y, imagecolorallocate($img, ...$color), $font, str_replace('&', '&amp;', $text));
    }

    private function icon(\GdImage $img, int $icon, float $size, float $angle, int $x, int $y): void {
        imagettftext($img, $size, $angle, $x, $y, imagecolorallocatealpha($img, 255, 255, 255, 90), $this->icons, mb_chr($icon));
    }

    /** @param string $path Relative to the website; only pictures inside of it are read */
    private function load(string $path): ?\GdImage {
        $file = $path === '' ? false : realpath(__BASE_DIR . "/$path");

        if ($file === false || !str_starts_with($file, realpath(__BASE_DIR) . '/')) {
            return null;
        }

        return @imagecreatefromstring((string) file_get_contents($file)) ?: null;
    }

    private function save(\GdImage $img, string $name): void {
        $file = "{$this->out}/$name";

        if ((!is_dir(dirname($file)) && !mkdir(dirname($file), 0775, true)) || !imagejpeg($img, $file, 88)) {
            throw new \RuntimeException("Cannot write $file");
        }
    }
}
