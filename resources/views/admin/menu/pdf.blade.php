<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="utf-8">
<style>
    @page { margin: 14px; }
    body {
        font-family: DejaVu Sans, sans-serif;
        background: #fbf8f2;
        color: #1c1917;
        margin: 0;
        padding: 10px;
    }
    .outer-frame {
        border: 3px solid #1f6f43;
        padding: 6px;
        background: #fbf8f2;
    }
    .inner-frame {
        border: 1.5px solid #ee8c10;
        padding: 20px 24px;
        background: #ffffff;
    }
    .header {
        text-align: center;
        border-bottom: 2px solid #d5ecdc;
        padding-bottom: 14px;
        margin-bottom: 18px;
    }
    .brand {
        font-size: 26px;
        font-weight: bold;
        color: #12432a;
        letter-spacing: 1px;
        text-transform: uppercase;
    }
    .tagline {
        font-size: 11px;
        color: #cc6f06;
        font-weight: bold;
        letter-spacing: 2px;
        text-transform: uppercase;
        margin-top: 4px;
    }
    .veg-pill {
        display: inline-block;
        margin-top: 8px;
        background: #eef7f1;
        color: #185836;
        border: 1px solid #acd8bb;
        padding: 3px 10px;
        border-radius: 999px;
        font-size: 9px;
        font-weight: bold;
        letter-spacing: 1px;
    }
    .cat-block {
        margin-bottom: 16px;
        page-break-inside: avoid;
    }
    .cat-title {
        font-size: 14px;
        font-weight: bold;
        color: #ffffff;
        background: #1f6f43;
        padding: 5px 12px;
        border-radius: 4px;
        text-transform: uppercase;
        letter-spacing: 1px;
        margin-bottom: 8px;
    }
    table.items {
        width: 100%;
        border-collapse: collapse;
    }
    table.items td {
        padding: 6px 4px;
        border-bottom: 1px dashed #e7e5e4;
        vertical-align: top;
    }
    .dish-name {
        font-size: 12px;
        font-weight: bold;
        color: #1c1917;
    }
    .dish-meta {
        font-size: 9px;
        color: #1f6f43;
        font-weight: bold;
    }
    .dish-desc {
        font-size: 9.5px;
        color: #57534e;
        margin-top: 2px;
    }
    .dish-variants {
        font-size: 9.5px;
        color: #cc6f06;
        font-weight: bold;
        margin-top: 2px;
    }
    .price {
        text-align: right;
        font-size: 12px;
        font-weight: bold;
        color: #12432a;
        white-space: nowrap;
        width: 85px;
    }
    .footer {
        margin-top: 16px;
        padding-top: 10px;
        border-top: 1.5px solid #d5ecdc;
        text-align: center;
        font-size: 10px;
        color: #57534e;
    }
</style>
</head>
<body>
<div class="outer-frame">
    <div class="inner-frame">
        <div class="header">
            <div class="brand">{{ $restaurantName }}</div>
            <div class="tagline">{{ $restaurantTagline ?: 'Freshly Prepared · Pure Vegetarian' }}</div>
            <div class="veg-pill">100% PURE VEG MENU</div>
        </div>

        @foreach ($categories as $cat)
            <div class="cat-block">
                <div class="cat-title">{{ $cat->name }}</div>
                <table class="items">
                    @foreach ($cat->menuItems as $item)
                        <tr>
                            <td>
                                <span class="dish-name">{{ $item->name }}</span>
                                @if ($item->jain_available)
                                    <span class="dish-meta">&nbsp;· Jain</span>
                                @endif
                                @if ($item->description)
                                    <div class="dish-desc">{{ $item->description }}</div>
                                @endif
                                @if (!empty($item->variants))
                                    <div class="dish-variants">
                                        @foreach ($item->variants as $v)
                                            {{ $v['name'] }}: {{ \App\Models\Setting::money($v['price']) }}@if(!$loop->last) &nbsp;|&nbsp; @endif
                                        @endforeach
                                    </div>
                                @endif
                            </td>
                            <td class="price">{{ \App\Models\Setting::money($item->price) }}</td>
                        </tr>
                    @endforeach
                </table>
            </div>
        @endforeach

        <div class="footer">
            <strong>{{ $restaurantName }}</strong> · Scan the table QR code to order directly from your phone · Thank you!
        </div>
    </div>
</div>
</body>
</html>
