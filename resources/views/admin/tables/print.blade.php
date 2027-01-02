<!DOCTYPE html>
<html lang="en">
<head>
    @include('partials.head', ['title' => 'Print QR codes'])
    <style>
        @page { size: A4; margin: 12mm; }
        @media print { .no-print { display: none !important; } body { background: #fff !important; } }
        .qr svg { width: 100%; height: auto; }
    </style>
</head>
<body class="bg-stone-100 font-sans"
      x-data="{
          allCodes: @js($tables->pluck('code')->values()),
          selected: @js($tables->pluck('code')->values()),
          toggle(code) {
              if (this.selected.includes(code)) {
                  this.selected = this.selected.filter(c => c !== code);
              } else {
                  this.selected.push(code);
              }
          },
          selectAll() { this.selected = [...this.allCodes]; },
          selectOnly(code) { this.selected = [code]; },
          clearAll() { this.selected = []; }
      }">
<div class="no-print sticky top-0 z-20 border-b border-stone-200 bg-white px-6 py-3.5 shadow-xs">
    <div class="mx-auto flex max-w-5xl flex-wrap items-center justify-between gap-3">
        <div class="flex flex-wrap items-center gap-2">
            <a href="{{ route('admin.tables.index') }}" class="btn-light btn-sm">← Back</a>
            <span class="text-sm font-bold text-stone-800" x-text="selected.length + ' of ' + allCodes.length + ' table(s) selected'"></span>
            <button type="button" @click="selectAll()" class="btn-light btn-sm">All</button>
            <button type="button" @click="clearAll()" class="btn-light btn-sm">Clear</button>
        </div>

        <button type="button" onclick="window.print()" :disabled="selected.length === 0" class="btn-primary btn-sm inline-flex items-center gap-1.5">
            <svg class="size-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M17 17h2a2 2 0 002-2v-4a2 2 0 00-2-2H5a2 2 0 00-2 2v4a2 2 0 002 2h2m2 4h6a2 2 0 002-2v-4a2 2 0 00-2-2H9a2 2 0 00-2 2v4a2 2 0 002 2zm8-12V5a2 2 0 00-2-2H9a2 2 0 00-2 2v4h10z"/></svg>
            Print Selected
        </button>
    </div>

    {{-- Table Selection Pills --}}
    <div class="mx-auto mt-3 flex max-w-5xl flex-wrap items-center gap-1.5">
        <span class="mr-1 text-xs font-semibold text-stone-400">Pick tables:</span>
        @foreach ($tables as $t)
            <button type="button"
                    @click="toggle('{{ $t->code }}')"
                    @dblclick="selectOnly('{{ $t->code }}')"
                    title="Click to toggle · Double-click for only {{ $t->name }}"
                    class="rounded-lg px-2.5 py-1 text-xs font-semibold transition"
                    :class="selected.includes('{{ $t->code }}')
                        ? 'bg-brand-600 text-white shadow-xs'
                        : 'bg-stone-100 text-stone-600 hover:bg-stone-200'">
                {{ $t->name }}
            </button>
        @endforeach
        <span class="ml-2 text-[11px] text-stone-400">(Tip: click to toggle, double-click for only one)</span>
    </div>
</div>

<div class="mx-auto p-6 print:p-0"
     :class="selected.length === 1 ? 'max-w-md print:flex print:min-h-[90vh] print:items-center print:justify-center' : 'grid max-w-4xl grid-cols-1 gap-6 sm:grid-cols-2 print:max-w-md print:grid-cols-1 print:gap-5'">
    @foreach ($tables as $t)
        <div x-show="selected.includes('{{ $t->code }}')"
             :class="selected.length === 1 ? 'w-full print:py-10' : ((selected.indexOf('{{ $t->code }}') % 2 === 1 && selected.indexOf('{{ $t->code }}') < selected.length - 1) ? 'print:break-after-page print:h-[126mm]' : 'print:h-[126mm]')"
             class="break-inside-avoid flex flex-col items-center justify-center rounded-3xl border-2 border-brand-700 bg-white p-6 text-center">
            <div class="font-display text-2xl font-bold text-brand-800">{{ \App\Models\Setting::get('restaurant_name') }}</div>
            <div class="mt-1 text-sm font-semibold uppercase tracking-widest text-saffron-600">Scan · Order · Enjoy</div>
            <div class="qr mx-auto my-4 w-52 print:w-48">{!! $qr->inline($t->url, 400) !!}</div>
            <div class="font-display text-4xl font-bold text-stone-900">{{ $t->name }}</div>
            <div class="mt-2 text-xs text-stone-500">Scan with your phone camera to see the menu &amp; order. No app needed.</div>
        </div>
    @endforeach
</div>

<div x-show="selected.length === 0" x-cloak class="no-print py-16 text-center text-sm text-stone-500">
    Select at least one table above to preview and print its QR code.
</div>
</body>
</html>
