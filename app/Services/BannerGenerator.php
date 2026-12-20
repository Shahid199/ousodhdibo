<?php

namespace App\Services;

use Spatie\Browsershot\Browsershot;

class BannerGenerator
{
    public function renderHtml($productUrl, $mrp, $discountPrice, $banner_bg_color, $banner_text_color)
    {
        $logo_url = 'https://sashealth.ltd/Curehealth.png';

        // $fileName = 'banner_' . time() . '.png';
        // $savePath = storage_path('app/public/banners/' . $fileName);

        Browsershot::html(view('banner', compact(
            'logo_url',
            'productUrl',
            'mrp',
            'discountPrice',
            'banner_bg_color',
            'banner_text_color'
        ))->render());

        // return 'storage/banners/' . $fileName;
    }
}