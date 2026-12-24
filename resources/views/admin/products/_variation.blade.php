{{-- One variation row. $i = index, $v = ProductVariation|null, $varAttrs = attributes used for variations --}}
<details class="repeater-row var-row" data-var-row @if(! $v) open @endif>
  <summary>
    <span>#</span>
    @foreach($varAttrs as $a)
      <select name="variations[{{ $i }}][options][{{ $a->name }}]" data-var-opt="{{ $a->name }}" onclick="event.stopPropagation()">
        <option value="">Any {{ $a->name }}…</option>
        @foreach($a->values as $val)<option @selected(($v?->options[$a->name] ?? null) === $val)>{{ $val }}</option>@endforeach
      </select>
    @endforeach
    <span style="margin-left:auto" class="link-muted">{{ $v ? money($v->price) : '' }}</span>
    <button type="button" class="link-danger" data-rm-row>Remove</button>
  </summary>
  <input type="hidden" name="variations[{{ $i }}][id]" value="{{ $v?->id }}">
  <div class="row-4">
    <div class="field"><label>SKU</label><input name="variations[{{ $i }}][sku]" value="{{ $v?->sku }}"></div>
    <div class="field"><label>Regular price</label><input type="number" step="0.01" min="0" name="variations[{{ $i }}][regular_price]" value="{{ $v?->regular_price }}" required></div>
    <div class="field"><label>Sale price</label><input type="number" step="0.01" min="0" name="variations[{{ $i }}][sale_price]" value="{{ $v?->sale_price }}"></div>
    <div class="field"><label>Stock qty</label><input type="number" name="variations[{{ $i }}][stock_quantity]" value="{{ $v?->stock_quantity }}" placeholder="Unlimited"></div>
  </div>
  <div class="row-4">
    <div class="field"><label>Stock status</label><select name="variations[{{ $i }}][stock_status]">@foreach(['instock' => 'In stock', 'outofstock' => 'Out of stock', 'onbackorder' => 'Backorder'] as $k => $l)<option value="{{ $k }}" @selected(($v?->stock_status ?? 'instock') === $k)>{{ $l }}</option>@endforeach</select></div>
    <div class="field"><label>Swatch colour</label><input type="color" name="variations[{{ $i }}][swatch_color]" value="{{ $v?->swatch_color ?: '#e0457b' }}" style="height:39px;padding:3px"></div>
    <div class="field"><label>Image</label><input type="file" name="variations[{{ $i }}][image_file]" accept="image/*" style="font-size:.8rem"></div>
    <div class="field"><label>&nbsp;</label><label class="check"><input type="checkbox" name="variations[{{ $i }}][is_active]" value="1" @checked($v?->is_active ?? true)> Enabled</label></div>
  </div>
  @if($v?->image)<img src="{{ media($v->image) }}" alt="" style="width:56px;height:56px;border-radius:8px;object-fit:cover">@endif
</details>
