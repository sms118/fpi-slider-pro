<?php
declare(strict_types=1);
namespace FpiSliderPro\Library\Visual;
defined('_JEXEC') or die;

/** Canonical design tokens shared by the six visual skin systems. */
final class SkinTokenRegistry
{
    private const TOKENS = [
        'dark_luxury'=>['surface'=>'#11100e','surface_alt'=>'#211d17','text'=>'#f8f1e5','muted'=>'#b8ad9c','accent'=>'#c9a96e','radius'=>'3px','shadow'=>'0 24px 70px rgba(0,0,0,.42)','font'=>'Inter, Arial, sans-serif','heading_font'=>'Georgia, Times New Roman, serif','button'=>'champagne','button_radius'=>'2px','media_radius'=>'2px'],
        'clean_minimal'=>['surface'=>'#ffffff','surface_alt'=>'#f3f5f8','text'=>'#171b24','muted'=>'#697386','accent'=>'#2563eb','radius'=>'12px','shadow'=>'0 10px 28px rgba(20,30,50,.07)','font'=>'Inter, Arial, sans-serif','heading_font'=>'Inter, Arial, sans-serif','button'=>'solid','button_radius'=>'7px','media_radius'=>'8px'],
        'glass_modern'=>['surface'=>'rgba(20,25,40,.58)','surface_alt'=>'rgba(255,255,255,.12)','text'=>'#ffffff','muted'=>'#d5d9e3','accent'=>'#9b8cff','radius'=>'22px','shadow'=>'0 18px 55px rgba(0,0,0,.28)','font'=>'Inter, Arial, sans-serif','heading_font'=>'Inter, Arial, sans-serif','button'=>'glass','button_radius'=>'999px','media_radius'=>'18px'],
        'bold_editorial'=>['surface'=>'#f2efe8','surface_alt'=>'#e5dfd2','text'=>'#171512','muted'=>'#5f5a51','accent'=>'#e34b32','radius'=>'0px','shadow'=>'none','font'=>'Arial, sans-serif','heading_font'=>'Georgia, Times New Roman, serif','button'=>'block','button_radius'=>'0px','media_radius'=>'0px'],
        'corporate_premium'=>['surface'=>'#101d35','surface_alt'=>'#1a2d4c','text'=>'#f7f9fc','muted'=>'#b8c4d6','accent'=>'#68a5ff','radius'=>'12px','shadow'=>'0 18px 48px rgba(4,14,32,.3)','font'=>'Inter, Arial, sans-serif','heading_font'=>'Inter, Arial, sans-serif','button'=>'corporate','button_radius'=>'7px','media_radius'=>'9px'],
        'neon_creative'=>['surface'=>'#090b18','surface_alt'=>'#15152b','text'=>'#f6f3ff','muted'=>'#b7b2d3','accent'=>'#b65cff','radius'=>'16px','shadow'=>'0 0 34px rgba(182,92,255,.24)','font'=>'Inter, Arial, sans-serif','heading_font'=>'Inter, Arial, sans-serif','button'=>'neon','button_radius'=>'8px','media_radius'=>'12px'],
    ];

    public static function get(string $skin): ?array { return self::TOKENS[$skin] ?? null; }
    public static function all(): array { return self::TOKENS; }
}
