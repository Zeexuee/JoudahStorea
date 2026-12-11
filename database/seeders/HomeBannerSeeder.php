<?php

namespace Database\Seeders;

use App\Models\HomeBanner;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Storage;

class HomeBannerSeeder extends Seeder
{
    /**
     * Seed initial homepage banners only if none exist yet.
     */
    public function run(): void
    {
        if (HomeBanner::count() > 0) {
            return;
        }

        foreach (HomeBanner::defaultSlides() as $slide) {
            $desktopPath = $this->copyAssetToPublicStorage($slide['desktop_image'], 'banners/desktop');
            $mobilePath = $slide['mobile_image']
                ? $this->copyAssetToPublicStorage($slide['mobile_image'], 'banners/mobile')
                : null;

            HomeBanner::create([
                'title' => $slide['title'],
                'subtitle' => $slide['subtitle'],
                'desktop_image' => $desktopPath,
                'mobile_image' => $mobilePath,
                'link_url' => $slide['link_url'],
                'cta_text' => $slide['cta_text'],
                'show_overlay_text' => $slide['show_overlay_text'],
                'sort_order' => $slide['sort_order'],
                'is_active' => true,
            ]);
        }
    }

    private function copyAssetToPublicStorage(string $assetPath, string $targetDirectory): string
    {
        $sourceFullPath = public_path($assetPath);

        if (!File::exists($sourceFullPath)) {
            return $assetPath;
        }

        $filename = basename($assetPath);
        $targetPath = $targetDirectory . '/' . $filename;

        if (!Storage::disk('public')->exists($targetPath)) {
            Storage::disk('public')->put($targetPath, File::get($sourceFullPath));
        }

        return $targetPath;
    }
}
