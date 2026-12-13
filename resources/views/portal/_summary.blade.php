{{-- Donut and table. Every category and open project is rendered; empty ones are hidden so the script only updates values. --}}
<section @class(['summary', 'wide' => ! empty($wide)])>
  <p class="eyebrow">{{ __('invest.overview') }}</p>
  <h2>{{ __('invest.summary') }}</h2>
  <div class="donut" aria-hidden="true">
    <svg viewBox="0 0 156 156">
      <circle cx="78" cy="78" r="68" class="track"/>
      @php($offset = 0)
      @foreach ($rows as $row)
        @php($len = max(0, min($row->percent, 100 - $offset)))
        <circle cx="78" cy="78" r="68" pathLength="100" data-arc="{{ $row->category->id }}" style="stroke:var(--c{{ $row->colour }})"
                stroke-dasharray="{{ max(0, $len - .6) }} 100" stroke-dashoffset="{{ -$offset }}"/>
        @php($offset += $len)
      @endforeach
    </svg>
    <p><b data-total>{{ $total }}%</b><span>{{ __('invest.allocated_label') }}</span></p>
  </div>
  <table>
    <thead><tr><th scope="col">{{ __('invest.col_name') }}</th><th scope="col">%</th><th scope="col">{{ __('invest.col_amount') }}</th></tr></thead>
    @foreach ($rows as $row)
      <tbody data-row="{{ $row->category->id }}" @if ($row->percent === 0) hidden @endif>
        <tr>
          <th scope="row"><i style="background:var(--c{{ $row->colour }})"></i>{{ $row->category->t('name') }}
            @if ($row->projects->isEmpty())<small>{{ __('invest.propose') }}</small>@endif</th>
          <td data-pct>{{ $row->percent }}%</td><td data-eur>{{ eur($plan->amount($row->percent)) }}</td>
        </tr>
        @foreach ($row->projects as $item)
          <tr class="sub" data-sub="{{ $item->model->id }}" @if ($item->percent === 0) hidden @endif>
            <th scope="row">{{ $item->model->name }}</th>
            {{-- A single project repeats the category figures, so they are shown once. --}}
            <td data-pct @class(['same' => $item->percent === $row->percent])>{{ $item->percent }}%</td>
            <td data-eur @class(['same' => $item->percent === $row->percent])>{{ eur($plan->amount($item->percent)) }}</td>
          </tr>
        @endforeach
      </tbody>
    @endforeach
    <tfoot @if ($total === 0) hidden @endif><tr><th scope="row">{{ __('invest.total') }}</th><td data-total>{{ $total }}%</td><td data-total-eur>{{ eur($plan->amount($total)) }}</td></tr></tfoot>
  </table>
  <p class="empty" @if ($total > 0) hidden @endif>{{ __('invest.empty') }}</p>
</section>
