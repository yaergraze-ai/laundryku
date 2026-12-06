@php
    $normalized = strtolower(trim((string) ($code ?? 'qris')));
    $sizeClass = ($size ?? 'md') === 'lg' ? 'neu-pay-logo neu-pay-logo-lg' : 'neu-pay-logo';
@endphp
<span class="{{ $sizeClass }}" aria-hidden="true">
    @switch($normalized)
        @case('qris')
            <svg viewBox="0 0 88 28" fill="none" xmlns="http://www.w3.org/2000/svg">
                <rect x="3" y="4" width="8" height="8" rx="1.2" stroke="#1E242B" stroke-width="2"/>
                <rect x="6" y="7" width="2" height="2" fill="#D81E27"/>
                <rect x="14" y="4" width="8" height="8" rx="1.2" stroke="#1E242B" stroke-width="2"/>
                <rect x="17" y="7" width="2" height="2" fill="#1E242B"/>
                <rect x="3" y="15" width="8" height="8" rx="1.2" stroke="#1E242B" stroke-width="2"/>
                <rect x="6" y="18" width="2" height="2" fill="#1E242B"/>
                <rect x="14" y="15" width="3.2" height="3.2" fill="#D81E27"/>
                <rect x="19" y="15" width="3" height="3" fill="#1E242B"/>
                <rect x="14" y="20" width="8" height="3" rx="0.8" fill="#1E242B"/>
                <text x="27" y="19.5" fill="#1E242B" font-family="'Plus Jakarta Sans',system-ui,sans-serif" font-size="14" font-weight="800" letter-spacing="0.4">QRIS</text>
                <rect x="27" y="22.5" width="36" height="2" rx="1" fill="#D81E27"/>
            </svg>
            @break

        @case('gopay')
            <svg viewBox="0 0 88 28" fill="none" xmlns="http://www.w3.org/2000/svg">
                <circle cx="13" cy="14" r="9.5" fill="#00AED6"/>
                <rect x="8.5" y="10.2" width="9" height="7.6" rx="2.2" fill="#FFFFFF"/>
                <circle cx="14.6" cy="14" r="1.4" fill="#00AED6"/>
                <text x="26" y="18.5" fill="#0E6F88" font-family="'Plus Jakarta Sans',system-ui,sans-serif" font-size="13.5" font-weight="800" letter-spacing="-0.2">gopay</text>
            </svg>
            @break

        @case('shopeepay')
            <svg viewBox="0 0 96 28" fill="none" xmlns="http://www.w3.org/2000/svg">
                <rect x="2" y="4" width="20" height="20" rx="5" fill="#EE4D2D"/>
                <path d="M8.5 10V8.8a3.5 3.5 0 0 1 7 0V10" stroke="#FFFFFF" stroke-width="1.6" stroke-linecap="round"/>
                <path d="M6.5 10h11l-.8 9.2a1.5 1.5 0 0 1-1.5 1.3H8.8a1.5 1.5 0 0 1-1.5-1.3L6.5 10Z" stroke="#FFFFFF" stroke-width="1.6" stroke-linejoin="round"/>
                <text x="26" y="18" fill="#C93B1E" font-family="'Plus Jakarta Sans',system-ui,sans-serif" font-size="11.2" font-weight="800" letter-spacing="-0.2">ShopeePay</text>
            </svg>
            @break

        @case('va_bca')
        @case('bca')
            <svg viewBox="0 0 88 28" fill="none" xmlns="http://www.w3.org/2000/svg">
                <rect x="2" y="4" width="21" height="20" rx="5" fill="#00529C"/>
                <path d="M7.5 17.5c0-4 2.5-7 6.5-7 1.8 0 3.2.6 4.2 1.6l-1.9 2.1c-.6-.6-1.3-.9-2.2-.9-2 0-3.3 1.6-3.3 4.2h-3.3Z" fill="#FFFFFF"/>
                <circle cx="15" cy="17" r="2.2" fill="#5DB2FF"/>
                <text x="27" y="19" fill="#00529C" font-family="'Plus Jakarta Sans',system-ui,sans-serif" font-size="15.5" font-weight="800" letter-spacing="0.4">BCA</text>
            </svg>
            @break

        @case('va_mandiri')
        @case('mandiri')
            <svg viewBox="0 0 92 28" fill="none" xmlns="http://www.w3.org/2000/svg">
                <path d="M4 10.5C15 4 33 4 46 8.5c-11-.5-26 .5-38 4.2L4 10.5Z" fill="#F5A623"/>
                <path d="M36 7c15-3 32-2.5 50 2-15-1-32-1-45 1.8L36 7Z" fill="#003D79"/>
                <text x="5" y="22" fill="#003D79" font-family="'Plus Jakarta Sans',system-ui,sans-serif" font-size="14" font-weight="800" letter-spacing="-0.2">mandiri</text>
            </svg>
            @break

        @case('va_bni')
        @case('bni')
            <svg viewBox="0 0 88 28" fill="none" xmlns="http://www.w3.org/2000/svg">
                <rect x="2" y="5" width="8" height="18" rx="2.5" fill="#F15A22"/>
                <path d="M12.5 6.5H19c2.8 0 4.8 1.5 4.8 3.9 0 1.4-.7 2.5-1.9 3.1 1.5.6 2.4 1.9 2.4 3.5 0 2.7-2.2 4.5-5.3 4.5h-6.5v-15Z" fill="#005E6A"/>
                <text x="28" y="19" fill="#005E6A" font-family="'Plus Jakarta Sans',system-ui,sans-serif" font-size="15.5" font-weight="800" letter-spacing="0.5">BNI</text>
            </svg>
            @break

        @case('va_bri')
        @case('bri')
            <svg viewBox="0 0 88 28" fill="none" xmlns="http://www.w3.org/2000/svg">
                <rect x="2" y="4" width="20" height="20" rx="4.5" fill="#00529C"/>
                <path d="M7.5 8.5h5.2c2.1 0 3.5 1.1 3.5 2.8 0 1-.5 1.8-1.4 2.2 1.2.4 1.9 1.4 1.9 2.7 0 2-1.6 3.3-4 3.3H7.5v-11Zm2.7 4.2h2.2c.8 0 1.3-.4 1.3-1s-.5-1-1.3-1h-2.2v2Zm0 4.6h2.4c1 0 1.6-.4 1.6-1.2 0-.8-.6-1.2-1.6-1.2h-2.4v2.4Z" fill="#FFFFFF"/>
                <text x="27" y="19" fill="#00529C" font-family="'Plus Jakarta Sans',system-ui,sans-serif" font-size="15.5" font-weight="800" letter-spacing="0.5">BRI</text>
            </svg>
            @break

        @case('va_permata')
        @case('permata')
            <svg viewBox="0 0 92 28" fill="none" xmlns="http://www.w3.org/2000/svg">
                <polygon points="12,3.5 21,14 12,24.5 3,14" fill="#67B346"/>
                <polygon points="12,3.5 21,14 12,14" fill="#006838"/>
                <polygon points="12,14 21,14 12,24.5" fill="#2E8B4B"/>
                <text x="25" y="18.2" fill="#005B32" font-family="'Plus Jakarta Sans',system-ui,sans-serif" font-size="12.2" font-weight="800" letter-spacing="-0.2">Permata</text>
            </svg>
            @break

        @case('va_cimb')
        @case('cimb')
            <svg viewBox="0 0 88 28" fill="none" xmlns="http://www.w3.org/2000/svg">
                <rect x="2" y="4" width="20" height="20" rx="4.5" fill="#7A0019"/>
                <polygon points="12,8 17.5,14 12,20 6.5,14" fill="#E31837"/>
                <text x="26" y="18.8" fill="#7A0019" font-family="'Plus Jakarta Sans',system-ui,sans-serif" font-size="14" font-weight="800" letter-spacing="0.2">CIMB</text>
            </svg>
            @break

        @case('va_bsi')
        @case('bsi')
            <svg viewBox="0 0 88 28" fill="none" xmlns="http://www.w3.org/2000/svg">
                <circle cx="12" cy="14" r="9.5" fill="#00A39D"/>
                <polygon points="15.5,7 17,10.2 20.5,10.6 17.9,13 18.6,16.5 15.5,14.8 12.4,16.5 13.1,13 10.5,10.6 14,10.2" fill="#F6A81D"/>
                <text x="26" y="19" fill="#007E79" font-family="'Plus Jakarta Sans',system-ui,sans-serif" font-size="15" font-weight="800" letter-spacing="0.5">BSI</text>
            </svg>
            @break

        @case('alfamart')
            <svg viewBox="0 0 92 28" fill="none" xmlns="http://www.w3.org/2000/svg">
                <rect x="2" y="5" width="88" height="3.2" rx="1.6" fill="#D61F26"/>
                <rect x="2" y="9.2" width="88" height="2" rx="1" fill="#0057A8"/>
                <rect x="2" y="21.5" width="88" height="2.4" rx="1.2" fill="#FFC20E"/>
                <text x="9" y="19" fill="#D61F26" font-family="'Plus Jakarta Sans',system-ui,sans-serif" font-size="12.5" font-weight="800" letter-spacing="-0.2">Alfamart</text>
            </svg>
            @break

        @case('indomaret')
            <svg viewBox="0 0 92 28" fill="none" xmlns="http://www.w3.org/2000/svg">
                <rect x="2" y="5" width="88" height="3" rx="1.5" fill="#0057A8"/>
                <rect x="2" y="9" width="88" height="2" rx="1" fill="#D61F26"/>
                <rect x="2" y="21.5" width="88" height="2.4" rx="1.2" fill="#FFC20E"/>
                <text x="6.5" y="19" fill="#0057A8" font-family="'Plus Jakarta Sans',system-ui,sans-serif" font-size="12" font-weight="800" letter-spacing="-0.3">Indomaret</text>
            </svg>
            @break

        @case('akulaku')
            <svg viewBox="0 0 92 28" fill="none" xmlns="http://www.w3.org/2000/svg">
                <rect x="2" y="4" width="20" height="20" rx="5" fill="#E62129"/>
                <path d="M12 8.2 7.2 19.5h2.6l.9-2.2h2.6l.9 2.2h2.6L12 8.2Zm-.7 7 .7-2 .7 2h-1.4Z" fill="#FFFFFF"/>
                <text x="26" y="18.2" fill="#C41920" font-family="'Plus Jakarta Sans',system-ui,sans-serif" font-size="12.4" font-weight="800" letter-spacing="-0.2">Akulaku</text>
            </svg>
            @break

        @case('kredivo')
            <svg viewBox="0 0 92 28" fill="none" xmlns="http://www.w3.org/2000/svg">
                <rect x="2" y="4" width="20" height="20" rx="5" fill="#1677FF"/>
                <path d="M8 8.5v11h2.4v-4.1l4.4 4.1h3.2l-5-4.8 4.8-6.2h-3l-4.4 5.5V8.5H8Z" fill="#FFFFFF"/>
                <circle cx="17.5" cy="9.5" r="2.2" fill="#FF7A00"/>
                <text x="26" y="18.2" fill="#0E59C6" font-family="'Plus Jakarta Sans',system-ui,sans-serif" font-size="12.6" font-weight="800" letter-spacing="-0.2">Kredivo</text>
            </svg>
            @break

        @case('ewallet')
            <svg viewBox="0 0 88 28" fill="none" xmlns="http://www.w3.org/2000/svg">
                <rect x="3" y="6" width="20" height="16" rx="4" fill="#00AED6"/>
                <rect x="15" y="11" width="8" height="6" rx="2" fill="#FFFFFF"/>
                <circle cx="18.5" cy="14" r="1.3" fill="#00AED6"/>
                <text x="27" y="18" fill="#0E6F88" font-family="'Plus Jakarta Sans',system-ui,sans-serif" font-size="11.5" font-weight="800">E-Wallet</text>
            </svg>
            @break

        @case('bank_transfer')
            <svg viewBox="0 0 88 28" fill="none" xmlns="http://www.w3.org/2000/svg">
                <rect x="3" y="5" width="20" height="18" rx="4" fill="#3D6B59"/>
                <path d="M13 8.5 7.5 12h11L13 8.5Zm-4 5.5v4.5h2V14H9Zm3 0v4.5h2V14h-2Zm3 0v4.5h2V14h-2Z" fill="#FFFFFF"/>
                <text x="27" y="18" fill="#2E5445" font-family="'Plus Jakarta Sans',system-ui,sans-serif" font-size="11.5" font-weight="800">Transfer</text>
            </svg>
            @break

        @case('cod')
            <svg viewBox="0 0 88 28" fill="none" xmlns="http://www.w3.org/2000/svg">
                <rect x="3" y="6" width="20" height="16" rx="4" fill="#A66E22"/>
                <path d="M7.5 11.5h7.5v5.5H7.5v-5.5Zm7.5 1.5h2.4l1.6 2v2h-4v-4Z" stroke="#FFFFFF" stroke-width="1.4" stroke-linejoin="round"/>
                <text x="28" y="18.5" fill="#7E5114" font-family="'Plus Jakarta Sans',system-ui,sans-serif" font-size="13.5" font-weight="800">COD</text>
            </svg>
            @break

        @case('cash')
        @default
            <svg viewBox="0 0 88 28" fill="none" xmlns="http://www.w3.org/2000/svg">
                <rect x="3" y="6" width="20" height="16" rx="4" fill="#3D6B59"/>
                <circle cx="13" cy="14" r="3.2" stroke="#FFFFFF" stroke-width="1.6"/>
                <text x="28" y="18.5" fill="#2E5445" font-family="'Plus Jakarta Sans',system-ui,sans-serif" font-size="13" font-weight="800">Tunai</text>
            </svg>
            @break
    @endswitch
</span>
