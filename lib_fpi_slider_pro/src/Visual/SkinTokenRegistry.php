<?php
declare(strict_types=1);
namespace FpiSliderPro\Library\Visual;
defined('_JEXEC') or die;

/** Design tokens are intentionally separate from engine structure. */
final class SkinTokenRegistry
{
    private const TOKENS = [
        'dark_luxury'=>['surface'=>'#111111','surface_alt'=>'#1c1a17','text'=>'#f8f4eb','muted'=>'#b8ad9c','accent'=>'#c9a96e','radius'=>'4px','shadow'=>'0 24px 70px rgba(0,0,0,.34)','button'=>'solid'],
        'clean_minimal'=>['surface'=>'#ffffff','surface_alt'=>'#f4f5f7','text'=>'#17191d','muted'=>'#737983','accent'=>'#2563eb','radius'=>'10px','shadow'=>'0 12px 32px rgba(20,30,50,.08)','button'=>'solid'],
        'glass_modern'=>['surface'=>'rgba(20,25,40,.48)','surface_alt'=>'rgba(255,255,255,.12)','text'=>'#ffffff','muted'=>'#d5d9e3','accent'=>'#8b7cff','radius'=>'22px','shadow'=>'0 18px 55px rgba(0,0,0,.22)','button'=>'glass'],
        'bold_editorial'=>['surface'=>'#f2efe8','surface_alt'=>'#e5dfd2','text'=>'#171512','muted'=>'#5f5a51','accent'=>'#e34b32','radius'=>'0px','shadow'=>'none','button'=>'block'],
        'corporate_premium'=>['surface'=>'#101d35','surface_alt'=>'#1a2d4c','text'=>'#f7f9fc','muted'=>'#b8c4d6','accent'=>'#68a5ff','radius'=>'12px','shadow'=>'0 18px 48px rgba(4,14,32,.24)','button'=>'solid'],
        'neon_creative'=>['surface'=>'#090b18','surface_alt'=>'#15152b','text'=>'#f6f3ff','muted'=>'#b7b2d3','accent'=>'#b65cff','radius'=>'16px','shadow'=>'0 0 34px rgba(182,92,255,.24)','button'=>'neon'],
    ];
    public static function get(string $skin): ?array { return self::TOKENS[$skin] ?? null; }
    public static function all(): array { return self::TOKENS; }
}
