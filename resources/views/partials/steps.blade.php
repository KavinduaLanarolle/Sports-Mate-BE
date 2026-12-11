<div class="steps-wrap">
    <div class="sm-steps" aria-hidden="true">
        @for ($i = 1; $i <= 3; $i++)<i class="{{ $i <= $step ? 'on' : '' }}"></i>@endfor
    </div>
    <span class="label">Step {{ $step }} of 3 · {{ ['Find', 'Pick your time', 'Review & pay'][$step - 1] }}</span>
</div>
