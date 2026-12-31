@use('Paymenter\Extensions\Others\Roost\Ui')
@if ($label)
<label for="{{ $for }}" {{ Ui::at('Label') }}>{{ $label }} @if ($required && ! ($hideRequiredIndicator ?? false)) <span class="text-destructive" aria-hidden="true">*</span> @endif</label>
@endif
