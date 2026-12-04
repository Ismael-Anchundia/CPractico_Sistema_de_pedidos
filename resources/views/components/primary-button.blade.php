<button {{ $attributes->merge(['type' => 'submit', 'class' => 'ds-button ds-button-primary']) }}>
    {{ $slot }}
</button>
