<?php

namespace Wexample\SymfonySeo\Service;

use RuntimeException;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Wexample\SymfonySeo\DependencyInjection\WexampleSymfonySeoExtension;

/**
 * Every icon a browser or a phone asks a site for, drawn from one square
 * picture (`favicon.source`): favicon.ico, the apple-touch-icon, the icons of
 * the web app manifest. Drawn once and kept in the cache directory, under a
 * name the source's size and date are part of: another picture is drawn
 * again, the same one is not. Nothing is kept in the service itself.
 */
class FaviconService
{
    final public const string FAVICON = 'favicon.ico';

    final public const string APPLE_TOUCH_ICON = 'apple-touch-icon.png';

    /** The sizes of the manifest's icons: what Android and installed apps ask. */
    final public const array MANIFEST_SIZES = [192, 512];

    /** The sizes held in favicon.ico: a tab, a bookmark, a shortcut. */
    final public const array ICO_SIZES = [16, 32, 48];

    private const int APPLE_TOUCH_SIZE = 180;

    public function __construct(
        #[Autowire(param: WexampleSymfonySeoExtension::PARAMETER_FAVICON_SOURCE)]
        private readonly ?string $source,
        #[Autowire('%kernel.cache_dir%/wexample_symfony_seo/favicon')]
        private readonly string $cacheDir,
    ) {
    }

    /** Whether the icons are drawn from a picture of the app's own. */
    public function hasSource(): bool
    {
        return null !== $this->source;
    }

    public function getFavicon(): string
    {
        return $this->cached(self::FAVICON, fn (): string => $this->drawIco(self::ICO_SIZES));
    }

    public function getAppleTouchIcon(): string
    {
        return $this->cached(self::APPLE_TOUCH_ICON, fn (): string => $this->drawPng(self::APPLE_TOUCH_SIZE));
    }

    /**
     * @param int $size one of MANIFEST_SIZES
     */
    public function getManifestIcon(int $size): string
    {
        if (! in_array($size, self::MANIFEST_SIZES, true)) {
            throw new RuntimeException(sprintf('No manifest icon of %d px: %s.', $size, implode(', ', self::MANIFEST_SIZES)));
        }

        return $this->cached('icon-'.$size.'.png', fn (): string => $this->drawPng($size));
    }

    private function cached(
        string $name,
        callable $draw
    ): string {
        $source = $this->readableSource();
        $key = substr(hash('xxh128', $source.'|'.filesize($source).'|'.filemtime($source)), 0, 16);
        $file = $this->cacheDir.'/'.$key.'-'.$name;

        if (is_file($file)) {
            return (string) file_get_contents($file);
        }

        $bytes = $draw();

        if (! is_dir($this->cacheDir)) {
            @mkdir($this->cacheDir, 0777, true);
        }
        // Written aside then moved: two requests drawing at once never read half a file.
        $temporary = $file.'.'.bin2hex(random_bytes(4));
        file_put_contents($temporary, $bytes);
        rename($temporary, $file);

        return $bytes;
    }

    private function readableSource(): string
    {
        if (null === $this->source) {
            throw new RuntimeException('No favicon.source configured: nothing to draw the icons from.');
        }

        if (! is_file($this->source) || ! is_readable($this->source)) {
            throw new RuntimeException(sprintf('favicon.source "%s" cannot be read.', $this->source));
        }

        return $this->source;
    }

    private function drawPng(int $size): string
    {
        if (! function_exists('imagecreatefromstring')) {
            throw new RuntimeException('Drawing the icons from favicon.source needs the gd extension.');
        }

        $source = imagecreatefromstring((string) file_get_contents($this->readableSource()));

        if (false === $source) {
            throw new RuntimeException(sprintf('favicon.source "%s" is not a picture gd reads.', $this->source));
        }

        $icon = imagecreatetruecolor($size, $size);
        imagealphablending($icon, false);
        imagesavealpha($icon, true);
        imagefill($icon, 0, 0, imagecolorallocatealpha($icon, 0, 0, 0, 127));
        // A picture not quite square is centred, whole, rather than stretched.
        $width = imagesx($source);
        $height = imagesy($source);
        $scale = $size / max($width, $height);
        $drawnWidth = (int) round($width * $scale);
        $drawnHeight = (int) round($height * $scale);
        imagecopyresampled(
            $icon,
            $source,
            intdiv($size - $drawnWidth, 2),
            intdiv($size - $drawnHeight, 2),
            0,
            0,
            $drawnWidth,
            $drawnHeight,
            $width,
            $height
        );

        ob_start();
        imagepng($icon, null, 9);

        return (string) ob_get_clean();
    }

    /**
     * An .ico holding a PNG per size, as every browser of the last fifteen
     * years reads one: a header, a directory entry per picture, the pictures.
     *
     * @param list<int> $sizes
     */
    private function drawIco(array $sizes): string
    {
        $pictures = array_map(fn (int $size): string => $this->drawPng($size), $sizes);
        $directory = '';
        $offset = 6 + 16 * count($sizes);

        foreach ($sizes as $index => $size) {
            $directory .= pack('CCCCvvVV', $size % 256, $size % 256, 0, 0, 1, 32, strlen($pictures[$index]), $offset);
            $offset += strlen($pictures[$index]);
        }

        return pack('vvv', 0, 1, count($sizes)).$directory.implode('', $pictures);
    }
}
