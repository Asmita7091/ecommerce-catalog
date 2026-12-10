<?php
/**
 * SVG Image Asset Generator for Wishlist Store
 */

$targetDir = __DIR__ . '/uploads/products/';
if (!is_dir($targetDir)) {
    mkdir($targetDir, 0755, true);
}

$images = [
    'face-serum.svg' => [
        'bg1' => '#FDF2F8', 'bg2' => '#FCE7F3',
        'title' => 'Radiance Rose Serum',
        'accent' => '#EC4899', 'dark' => '#BE185D',
        'icon' => '<path d="M280 140 C280 120 320 120 320 140 V170 H280 Z" fill="#F472B6"/>
                   <rect x="260" y="170" width="80" height="150" rx="16" fill="#FBCFE8"/>
                   <rect x="275" y="210" width="50" height="70" rx="6" fill="#FFFFFF"/>
                   <circle cx="300" cy="245" r="14" fill="#EC4899"/>
                   <path d="M295 110 H305 V140 H295 Z" fill="#BE185D"/>'
    ],
    'hydrating-cream.svg' => [
        'bg1' => '#F0FDFA', 'bg2' => '#CCFBF1',
        'title' => 'Botanical Hydrating Cream',
        'accent' => '#14B8A6', 'dark' => '#0F766E',
        'icon' => '<ellipse cx="300" cy="220" rx="80" ry="25" fill="#5EEAD4"/>
                   <path d="M220 220 C220 280 380 280 380 220 Z" fill="#99F6E4"/>
                   <rect x="235" y="180" width="130" height="35" rx="10" fill="#0D9488"/>
                   <ellipse cx="300" cy="180" rx="65" ry="12" fill="#14B8A6"/>'
    ],
    'floral-dress.svg' => [
        'bg1' => '#FFF1F2', 'bg2' => '#FFE4E6',
        'title' => 'Floral Maxi Dress',
        'accent' => '#FF666A', 'dark' => '#E11D48',
        'icon' => '<path d="M260 110 Q300 135 340 110 L360 180 L395 320 H205 L240 180 Z" fill="#FDA4AF"/>
                   <path d="M260 110 L280 180 H320 L340 110 Z" fill="#FB7185"/>
                   <rect x="240" y="175" width="120" height="12" rx="4" fill="#E11D48"/>
                   <circle cx="270" cy="230" r="10" fill="#FFF"/>
                   <circle cx="330" cy="260" r="12" fill="#FFF"/>
                   <circle cx="290" cy="290" r="9" fill="#FFF"/>'
    ],
    'trench-coat.svg' => [
        'bg1' => '#FAF5FF', 'bg2' => '#F3E8FF',
        'title' => 'Classic Trench Coat',
        'accent' => '#8B5CF6', 'dark' => '#443858',
        'icon' => '<path d="M240 100 L200 160 L220 320 H380 L400 160 L360 100 L300 130 Z" fill="#D8B4FE"/>
                   <path d="M260 100 L300 200 L340 100 Z" fill="#443858"/>
                   <rect x="230" y="195" width="140" height="15" rx="4" fill="#6B21A8"/>
                   <circle cx="315" cy="240" r="5" fill="#443858"/>
                   <circle cx="315" cy="275" r="5" fill="#443858"/>'
    ],
    'silk-blouse.svg' => [
        'bg1' => '#F5F3FF', 'bg2' => '#EDE9FE',
        'title' => 'Silk Blend Blouse',
        'accent' => '#A78BFA', 'dark' => '#443858',
        'icon' => '<path d="M250 115 L200 165 L230 290 H370 L400 165 L350 115 L300 145 Z" fill="#C4B5FD"/>
                   <path d="M275 115 L300 170 L325 115 Z" fill="#443858"/>
                   <circle cx="300" cy="205" r="4" fill="#7C3AED"/>
                   <circle cx="300" cy="235" r="4" fill="#7C3AED"/>'
    ],
    'linen-trousers.svg' => [
        'bg1' => '#F8FAFC', 'bg2' => '#F1F5F9',
        'title' => 'High-Waist Linen Trousers',
        'accent' => '#64748B', 'dark' => '#334155',
        'icon' => '<path d="M240 120 H360 L380 320 H320 L300 210 L280 320 H220 Z" fill="#CBD5E1"/>
                   <rect x="235" y="115" width="130" height="18" rx="4" fill="#64748B"/>
                   <line x1="300" y1="135" x2="300" y2="200" stroke="#475569" stroke-width="3"/>'
    ],
    'mens-blazer.svg' => [
        'bg1' => '#F8FAFC', 'bg2' => '#E2E8F0',
        'title' => 'Tailored Slim Fit Blazer',
        'accent' => '#3B82F6', 'dark' => '#1E293B',
        'icon' => '<path d="M230 110 L180 180 L210 320 H390 L420 180 L370 110 L300 150 Z" fill="#1E293B"/>
                   <path d="M260 110 L300 230 L340 110 Z" fill="#FFFFFF"/>
                   <path d="M295 140 L305 140 L300 200 Z" fill="#EF4444"/>
                   <circle cx="300" cy="255" r="5" fill="#94A3B8"/>'
    ],
    'oxford-shirt.svg' => [
        'bg1' => '#EFF6FF', 'bg2' => '#DBEAFE',
        'title' => 'Urban Oxford Cotton Shirt',
        'accent' => '#2563EB', 'dark' => '#1D4ED8',
        'icon' => '<path d="M240 115 L190 170 L220 310 H380 L410 170 L360 115 L300 145 Z" fill="#93C5FD"/>
                   <path d="M260 115 L300 155 L340 115 Z" fill="#1E40AF"/>
                   <line x1="300" y1="155" x2="300" y2="310" stroke="#1D4ED8" stroke-width="4"/>
                   <circle cx="300" cy="190" r="4" fill="#FFFFFF"/>
                   <circle cx="300" cy="230" r="4" fill="#FFFFFF"/>
                   <circle cx="300" cy="270" r="4" fill="#FFFFFF"/>'
    ],
    'denim-jacket.svg' => [
        'bg1' => '#F0F9FF', 'bg2' => '#E0F2FE',
        'title' => 'Casual Denim Jacket',
        'accent' => '#0284C7', 'dark' => '#0369A1',
        'icon' => '<path d="M230 110 L170 175 L200 310 H400 L430 175 L370 110 L300 145 Z" fill="#38BDF8"/>
                   <rect x="235" y="160" width="45" height="40" rx="4" fill="#0284C7"/>
                   <rect x="320" y="160" width="45" height="40" rx="4" fill="#0284C7"/>
                   <line x1="300" y1="145" x2="300" y2="310" stroke="#0369A1" stroke-width="5"/>'
    ],
    'crewneck-sweater.svg' => [
        'bg1' => '#FEF3C7', 'bg2' => '#FDE68A',
        'title' => 'Merino Wool Crewneck',
        'accent' => '#D97706', 'dark' => '#92400E',
        'icon' => '<path d="M240 115 L180 180 L210 310 H390 L420 180 L360 115 Q300 140 240 115 Z" fill="#F59E0B"/>
                   <path d="M260 115 Q300 135 340 115" stroke="#B45309" stroke-width="8" fill="none"/>
                   <rect x="210" y="295" width="180" height="15" rx="3" fill="#D97706"/>'
    ],
    'girls-dress.svg' => [
        'bg1' => '#FFF7ED', 'bg2' => '#FFEDD5',
        'title' => 'Pastel Ruffle Party Dress',
        'accent' => '#F97316', 'dark' => '#C2410C',
        'icon' => '<path d="M270 120 Q300 135 330 120 L350 175 L390 310 H210 L250 175 Z" fill="#FDBA74"/>
                   <circle cx="300" cy="175" r="14" fill="#EA580C"/>
                   <path d="M210 300 Q300 325 390 300" stroke="#EA580C" stroke-width="6" fill="none"/>'
    ],
    'girls-dungaree.svg' => [
        'bg1' => '#FDF4FF', 'bg2' => '#FAE8FF',
        'title' => 'Denim Floral Dungarees',
        'accent' => '#C026D3', 'dark' => '#86198F',
        'icon' => '<path d="M250 130 H350 V190 H250 Z" fill="#E879F9"/>
                   <path d="M260 90 V130 M340 90 V130" stroke="#A21CAF" stroke-width="10"/>
                   <path d="M240 190 H360 L380 315 H320 L300 240 L280 315 H220 Z" fill="#C026D3"/>'
    ],
    'boys-hoodie.svg' => [
        'bg1' => '#F1F5F9', 'bg2' => '#E2E8F0',
        'title' => 'Adventure Graphic Hoodie',
        'accent' => '#0F172A', 'dark' => '#334155',
        'icon' => '<path d="M250 110 C250 80 350 80 350 110" stroke="#0F172A" stroke-width="16" fill="none"/>
                   <path d="M240 120 L180 180 L210 310 H390 L420 180 L360 120 Z" fill="#475569"/>
                   <rect x="250" y="210" width="100" height="60" rx="8" fill="#334155"/>
                   <circle cx="300" cy="170" r="16" fill="#38BDF8"/>'
    ],
    'boys-polo.svg' => [
        'bg1' => '#ECFDF5', 'bg2' => '#D1FAE5',
        'title' => 'Striped Cotton Polo Shirt',
        'accent' => '#10B981', 'dark' => '#047857',
        'icon' => '<path d="M240 120 L180 170 L210 310 H390 L420 170 L360 120 L300 145 Z" fill="#34D399"/>
                   <path d="M260 120 L300 155 L340 120 Z" fill="#047857"/>
                   <line x1="210" y1="200" x2="390" y2="200" stroke="#065F46" stroke-width="6"/>
                   <line x1="210" y1="240" x2="390" y2="240" stroke="#FFFFFF" stroke-width="6"/>'
    ],
    'oil-diffuser.svg' => [
        'bg1' => '#F5F3FF', 'bg2' => '#EDE9FE',
        'title' => 'Ultrasonic Aroma Diffuser',
        'accent' => '#8B5CF6', 'dark' => '#6D28D9',
        'icon' => '<path d="M285 90 Q300 70 315 90 Q300 110 285 90 Z" fill="#A78BFA"/>
                   <ellipse cx="300" cy="220" rx="90" ry="80" fill="#DDD6FE"/>
                   <ellipse cx="300" cy="220" rx="70" ry="60" fill="#C4B5FD"/>
                   <rect x="230" y="280" width="140" height="20" rx="6" fill="#8B5CF6"/>'
    ],
    'smart-scale.svg' => [
        'bg1' => '#F8FAFC', 'bg2' => '#F1F5F9',
        'title' => 'Smart Digital Body Scale',
        'accent' => '#0284C7', 'dark' => '#0F172A',
        'icon' => '<rect x="200" y="120" width="200" height="180" rx="28" fill="#FFFFFF" stroke="#CBD5E1" stroke-width="8"/>
                   <rect x="260" y="145" width="80" height="35" rx="6" fill="#0F172A"/>
                   <text x="300" y="169" font-family="sans-serif" font-weight="bold" font-size="16" fill="#38BDF8" text-anchor="middle">64.5 KG</text>
                   <circle cx="300" cy="230" r="28" fill="#F1F5F9" stroke="#94A3B8" stroke-width="4"/>'
    ],
    'cookware-set.svg' => [
        'bg1' => '#FFFBEB', 'bg2' => '#FEF3C7',
        'title' => 'Ceramic Non-Stick Cookware',
        'accent' => '#F59E0B', 'dark' => '#B45309',
        'icon' => '<ellipse cx="300" cy="200" rx="100" ry="40" fill="#D97706"/>
                   <path d="M200 200 C200 280 400 280 400 200 Z" fill="#F59E0B"/>
                   <ellipse cx="300" cy="190" rx="95" ry="32" fill="#FEF3C7"/>
                   <rect x="390" y="195" width="80" height="16" rx="8" fill="#78350F"/>'
    ],
    'blender.svg' => [
        'bg1' => '#EFF6FF', 'bg2' => '#DBEAFE',
        'title' => 'High-Speed Smoothie Blender',
        'accent' => '#3B82F6', 'dark' => '#1D4ED8',
        'icon' => '<path d="M250 110 H350 L330 230 H270 Z" fill="#BFDBFE" stroke="#60A5FA" stroke-width="4"/>
                   <rect x="240" y="230" width="120" height="80" rx="12" fill="#1E40AF"/>
                   <circle cx="300" cy="270" r="14" fill="#93C5FD"/>
                   <rect x="235" y="100" width="130" height="15" rx="6" fill="#1D4ED8"/>'
    ],
    'pet-bed.svg' => [
        'bg1' => '#FDF2F8', 'bg2' => '#FCE7F3',
        'title' => 'Orthopedic Fluffy Pet Bed',
        'accent' => '#EC4899', 'dark' => '#BE185D',
        'icon' => '<ellipse cx="300" cy="230" rx="120" ry="60" fill="#F472B6"/>
                   <ellipse cx="300" cy="225" rx="90" ry="40" fill="#FDF2F8"/>
                   <circle cx="280" cy="215" r="8" fill="#DB2777"/>
                   <circle cx="300" cy="205" r="8" fill="#DB2777"/>
                   <circle cx="320" cy="215" r="8" fill="#DB2777"/>
                   <ellipse cx="300" cy="230" rx="16" ry="12" fill="#DB2777"/>'
    ],
    'pet-fountain.svg' => [
        'bg1' => '#F0FDFA', 'bg2' => '#CCFBF1',
        'title' => 'Ultra-Quiet Pet Fountain',
        'accent' => '#0D9488', 'dark' => '#115E59',
        'icon' => '<ellipse cx="300" cy="200" rx="90" ry="30" fill="#2DD4BF"/>
                   <path d="M210 200 C210 280 390 280 390 200 Z" fill="#14B8A6"/>
                   <path d="M300 140 V200" stroke="#042F2E" stroke-width="8" stroke-linecap="round"/>
                   <path d="M290 140 Q300 120 310 140" stroke="#5EEAD4" stroke-width="8" fill="none"/>'
    ],
    'yoga-mat.svg' => [
        'bg1' => '#ECFDF5', 'bg2' => '#D1FAE5',
        'title' => 'CoreBalance Eco Yoga Mat',
        'accent' => '#10B981', 'dark' => '#047857',
        'icon' => '<ellipse cx="230" cy="200" rx="30" ry="50" fill="#059669"/>
                   <ellipse cx="230" cy="200" rx="20" ry="35" fill="#34D399"/>
                   <path d="M230 150 L390 180 L390 270 L230 250 Z" fill="#10B981"/>
                   <line x1="260" y1="165" x2="260" y2="255" stroke="#A7F3D0" stroke-width="3" stroke-dasharray="6 4"/>'
    ],
    'resistance-bands.svg' => [
        'bg1' => '#FEF2F2', 'bg2' => '#FEE2E2',
        'title' => 'Smart Resistance Bands Set',
        'accent' => '#EF4444', 'dark' => '#B91C1C',
        'icon' => '<rect x="200" y="140" width="200" height="24" rx="12" fill="#EF4444"/>
                   <rect x="200" y="180" width="200" height="24" rx="12" fill="#F59E0B"/>
                   <rect x="200" y="220" width="200" height="24" rx="12" fill="#10B981"/>
                   <rect x="200" y="260" width="200" height="24" rx="12" fill="#3B82F6"/>'
    ],
    'action-cam.svg' => [
        'bg1' => '#F8FAFC', 'bg2' => '#E2E8F0',
        'title' => '4K Ultra HD Action Camera',
        'accent' => '#FF666A', 'dark' => '#0F172A',
        'icon' => '<rect x="200" y="140" width="200" height="140" rx="18" fill="#1E293B"/>
                   <circle cx="280" cy="210" r="45" fill="#334155" stroke="#FF666A" stroke-width="6"/>
                   <circle cx="280" cy="210" r="25" fill="#0F172A"/>
                   <rect x="345" y="170" width="40" height="35" rx="4" fill="#0284C7"/>
                   <circle cx="230" cy="160" r="6" fill="#EF4444"/>'
    ],
    'earbuds.svg' => [
        'bg1' => '#FAF5FF', 'bg2' => '#F3E8FF',
        'title' => 'True Wireless Pro Earbuds',
        'accent' => '#A855F7', 'dark' => '#443858',
        'icon' => '<rect x="230" y="150" width="140" height="110" rx="28" fill="#443858"/>
                   <line x1="230" y1="185" x2="370" y2="185" stroke="#6B21A8" stroke-width="3"/>
                   <circle cx="300" cy="220" r="5" fill="#22C55E"/>
                   <path d="M200 130 C200 110 220 110 220 130 V170 Z" fill="#BDA4FF"/>
                   <path d="M400 130 C400 110 380 110 380 130 V170 Z" fill="#BDA4FF"/>'
    ],
    'running-shoes.svg' => [
        'bg1' => '#FFF1F2', 'bg2' => '#FFE4E6',
        'title' => 'Velocity Air Running Shoes',
        'accent' => '#FF666A', 'dark' => '#E11D48',
        'icon' => '<path d="M190 240 C210 180 260 160 330 180 L380 210 C410 220 420 250 400 270 H190 Z" fill="#FF666A"/>
                   <path d="M180 265 H410 V285 C410 295 400 300 380 300 H190 C180 300 180 290 180 265 Z" fill="#FFFFFF" stroke="#CBD5E1" stroke-width="2"/>
                   <path d="M260 180 L290 220 M290 185 L320 225" stroke="#FFFFFF" stroke-width="4"/>'
    ],
    'leather-boots.svg' => [
        'bg1' => '#FEF3C7', 'bg2' => '#FDE68A',
        'title' => 'Handcrafted Leather Boots',
        'accent' => '#78350F', 'dark' => '#451A03',
        'icon' => '<path d="M240 120 H320 V220 L390 230 C410 240 410 270 390 280 H230 C220 280 220 250 240 220 Z" fill="#92400E"/>
                   <rect x="220" y="275" width="190" height="20" rx="4" fill="#451A03"/>
                   <line x1="280" y1="135" x2="280" y2="210" stroke="#FDE68A" stroke-width="3" stroke-dasharray="4 4"/>'
    ],
];

foreach ($images as $filename => $meta) {
    $svg = '<svg xmlns="http://www.w3.org/2000/svg" width="600" height="400" viewBox="0 0 600 400" fill="none">' . "\n";
    $svg .= '  <defs>' . "\n";
    $svg .= '    <linearGradient id="grad_' . md5($filename) . '" x1="0" y1="0" x2="600" y2="400" gradientUnits="userSpaceOnUse">' . "\n";
    $svg .= '      <stop stop-color="' . $meta['bg1'] . '"/>' . "\n";
    $svg .= '      <stop offset="1" stop-color="' . $meta['bg2'] . '"/>' . "\n";
    $svg .= '    </linearGradient>' . "\n";
    $svg .= '  </defs>' . "\n";
    $svg .= '  <rect width="600" height="400" rx="16" fill="url(#grad_' . md5($filename) . ')"/>' . "\n";
    $svg .= '  <!-- Product Illustration -->' . "\n";
    $svg .= '  <g>' . "\n";
    $svg .= '    ' . trim($meta['icon']) . "\n";
    $svg .= '  </g>' . "\n";
    $svg .= '  <!-- Brand Subtle Accent -->' . "\n";
    $svg .= '  <circle cx="560" cy="40" r="12" fill="' . $meta['accent'] . '" opacity="0.4"/>' . "\n";
    $svg .= '  <circle cx="540" cy="55" r="6" fill="' . $meta['dark'] . '" opacity="0.3"/>' . "\n";
    $svg .= '</svg>' . "\n";

    file_put_contents($targetDir . $filename, $svg);
    echo "Generated: {$filename}\n";
}

echo "Total generated: " . count($images) . " SVG images.\n";
