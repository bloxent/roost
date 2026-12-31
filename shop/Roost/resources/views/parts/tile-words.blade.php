<p class="truncate text-lg leading-tight font-bold">{{ $one['name'] }}</p>
@if ($one['price']) <p class="mt-1 text-sm font-medium text-accent tabular-nums">{{ $one['price'] }}</p> @endif
@if (! $one['sold'] && Paymenter\Extensions\Others\Roost\Design::get('card') === 'poster') <p class="mt-1 text-xs text-muted-foreground">{{ __('roost::shop.gone') }}</p> @endif
@if ($one['facts']) @include('roost::parts.facts', ['facts' => $one['facts'], 'class' => 'mt-3.5'])
@elseif ($one['line']) <p class="mt-1.5 line-clamp-2 text-sm text-muted-foreground">{{ $one['line'] }}</p> @endif
