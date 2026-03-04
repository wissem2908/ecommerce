<?php
// assets/images/placeholder.php – generate SVG placeholder on-the-fly
// Not needed if actual images are used, but useful for dev

header('Content-Type: image/svg+xml');
$w = (int)($_GET['w'] ?? 400);
$h = (int)($_GET['h'] ?? 400);
$w = min(max($w, 50), 1200);
$h = min(max($h, 50), 1200);

echo <<<SVG
<svg xmlns="http://www.w3.org/2000/svg" width="{$w}" height="{$h}" viewBox="0 0 {$w} {$h}">
  <rect fill="#F1F5F9" width="{$w}" height="{$h}"/>
  <text fill="#CBD5E1" font-family="Inter,sans-serif" font-size="18" font-weight="500"
        text-anchor="middle" x="50%" y="50%" dy=".3em">No Image</text>
  <path fill="none" stroke="#E2E8F0" stroke-width="1.5"
        d="M{$w}*0.35 {$h}*0.35 L{$w}*0.65 {$h}*0.35 L{$w}*0.65 {$h}*0.65 L{$w}*0.35 {$h}*0.65 Z"/>
</svg>
SVG;
