<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\Menus;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class MenusSeeder extends Seeder
{
    public function run(): void
    {
        $sourceImage = base_path('public/images/applogoC.png'); // source file path

        if (file_exists($sourceImage)) {
            $filename = (string) Str::uuid() . '.' . pathinfo($sourceImage, PATHINFO_EXTENSION);
            $path = Storage::disk('public')->putFileAs('categories', new \Illuminate\Http\File($sourceImage), $filename);
        } else {
            $path = null;
        }

        Menus::updateOrCreate(
            ['slug' => 'czaeyras-promo'],
            [
                'name' => "Czaeyra's Promo",
                'transaction_code' => uniqid(),
                'image_path' => $path,
                'description' => 'Special promo menu',
                'isActive' => true,
                'user_id' => 1
            ]
        );
    }
}
