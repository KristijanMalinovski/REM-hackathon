@if ($months->isNotEmpty())
  @php
    $count = $months->count();
    $ceiling = max(1, $months->max('capital'), $months->max('allocated'));
    $x = fn ($index) => 100 * ($index + .5) / $count;
    $y = fn ($amount) => 100 - 100 * $amount / $ceiling;
    $points = fn ($key) => $months->map(fn ($month, $index) => $x($index).','.$y($month[$key]))->implode(' ');
    $colours = $months->flatMap(fn ($month) => array_keys($month['split']))->unique()->values()->flip();
    $period = fn ($month) => $month['date']->translatedFormat('M Y');
    $title = $byProject ? __('invest.project_budget') : __('invest.category_budget');
  @endphp
  <div @class(['budget-charts', 'project-budgets' => $byProject]) data-budget>
    <section class="budget-breakdown">
      <p class="eyebrow">{{ __('invest.title') }}</p>
      <h2>{{ $title }}</h2>
      <div aria-live="polite">
        @foreach ($months as $month)
          @php
            $totalPercent = array_sum($month['split']);
            $split = $month['split'];
            if ($totalPercent < 100) {
                $split[0] = 100 - $totalPercent;
            }
            $offset = 0;
          @endphp
          <div class="budget-month" data-breakdown @unless ($loop->last) hidden @endunless>
            <div class="budget-pie">
              <svg viewBox="0 0 200 200" aria-hidden="true">
                @foreach ($split as $id => $percent)
                  @php
                    $length = 100 * $percent / max(100, $totalPercent);
                    $angle = ($offset + $length / 2) * M_PI / 50;
                  @endphp
                  <circle cx="100" cy="100" r="{{ $byProject ? 78 : 50 }}" pathLength="100" fill="none" stroke-width="{{ $byProject ? 36 : 100 }}"
                          transform="rotate(-90 100 100)" stroke="var(--slice-{{ $id ? $colours[$id] % 8 : 'rest' }})"
                          stroke-dasharray="{{ $byProject && $length < 100 ? $length * .985 : $length }} 100" stroke-dashoffset="{{ -$offset }}"/>
                  @if (! $byProject && $length >= 12 && $totalPercent <= 100)
                    <text x="{{ 100 + ($length == 100 ? 0 : 61 * sin($angle)) }}" y="{{ 100 - ($length == 100 ? 0 : 61 * cos($angle)) }}"
                          fill="{{ $id ? 'white' : 'var(--ink)' }}" text-anchor="middle" dominant-baseline="central">{{ $percent }}%</text>
                  @endif
                  @php($offset += $length)
                @endforeach
                @if ($byProject)
                  <text class="ring-total" x="100" y="104" text-anchor="middle">{{ $totalPercent }}%</text>
                  <text class="ring-date" x="100" y="125" text-anchor="middle">{{ $period($month) }}</text>
                @endif
              </svg>
            </div>
            <div class="budget-key">
              <b>{{ $byProject ? eur($month['allocated']) : $period($month) }}</b>
              @foreach ($split as $id => $percent)
                <div>
                  <i style="background:var(--slice-{{ $id ? $colours[$id] % 8 : 'rest' }})"></i>
                  <span>{{ $id ? $budgetLabels->get($id, '#'.$id) : __('invest.unassigned') }}</span>
                  <b>{{ $percent }}% · {{ eur($month['capital'] * $percent / 100) }}</b>
                </div>
              @endforeach
              @if ($totalPercent > 100)
                <p class="err">{{ __('invest.bar.over', ['percent' => $totalPercent - 100, 'amount' => eur($month['allocated'] - $month['capital'])]) }}</p>
              @endif
            </div>
          </div>
        @endforeach
      </div>
    </section>
    <section class="budget-trend">
      <p class="eyebrow">{{ $count > 1 ? $period($months->first()).' – ' : '' }}{{ $period($months->last()) }}</p>
      <h2>{{ __('invest.budget_timeline') }}</h2>
      @foreach ($months as $month)
        <div class="budget-readout" data-readout @unless ($loop->last) hidden @endunless>
          <span>{{ $byProject ? __('invest.assigned_projects') : __('invest.allocated_label') }} <b>{{ eur($month['allocated']) }}</b></span>
          <span>{{ __('invest.committed') }} <b>{{ eur($month['capital']) }}</b></span>
        </div>
      @endforeach
      <div class="budget-axis">
        <div class="budget-scale" aria-hidden="true">
          @foreach ([1, .75, .5, .25, 0] as $tick)
            <span>{{ eur($ceiling * $tick) }}</span>
          @endforeach
        </div>
        <div class="budget-plot">
          <svg viewBox="0 0 100 100" preserveAspectRatio="none" aria-hidden="true">
            @foreach ([0, 25, 50, 75, 100] as $tick)
              <path d="M0 {{ $tick }}H100" stroke="var(--line)" stroke-dasharray="3 4"/>
            @endforeach
            @unless ($byProject)
            <defs>
              <linearGradient id="budget-fill" x2="0" y2="1">
                <stop stop-color="currentColor" stop-opacity=".35"/>
                <stop offset="1" stop-color="currentColor" stop-opacity=".03"/>
              </linearGradient>
            </defs>
            @if ($count > 1)
              <polygon points="{{ $x(0) }},100 {{ $points('allocated') }} {{ $x($count - 1) }},100" fill="url(#budget-fill)"/>
              <polyline points="{{ $points('allocated') }}" stroke="currentColor" stroke-width="3"/>
            @endif
            <polyline points="0,{{ $y($months->first()['capital']) }} {{ $points('capital') }} 100,{{ $y($months->last()['capital']) }}" stroke="var(--budget-limit)" stroke-width="2" stroke-dasharray="6 5"/>
            @endunless
          </svg>
          @foreach ($months as $month)
            <button type="button" class="budget-point" style="--level:{{ $y($month['allocated']) }}%" aria-pressed="{{ $loop->last ? 'true' : 'false' }}"
                    aria-label="{{ $period($month) }}, {{ __('invest.bar.allocated', ['percent' => array_sum($month['split']), 'amount' => eur($month['allocated'])]) }}, {{ __('invest.committed') }} {{ eur($month['capital']) }}">
              @if ($byProject)
                <i class="budget-stack" aria-hidden="true" style="height:{{ 100 * max($month['capital'], $month['allocated']) / $ceiling }}%">
                  @foreach ($month['split'] as $projectId => $share)
                    <i style="height:{{ 100 * $share / max(100, array_sum($month['split'])) }}%;background:var(--slice-{{ $colours[$projectId] % 8 }})"></i>
                  @endforeach
                </i>
              @endif
              <span>{{ $month['date']->translatedFormat('M') }}</span>
            </button>
          @endforeach
        </div>
      </div>
      <p class="muted">{{ $count > 1 ? __('invest.choose_month') : __('invest.first_month') }}</p>
    </section>
  </div>
  @push('after')
    <script defer src="/js/budget.js?v={{ filemtime(public_path('js/budget.js')) }}"></script>
  @endpush
@endif
