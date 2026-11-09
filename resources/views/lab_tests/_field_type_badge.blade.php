@switch($fieldType)
    @case('numeric')
        <span class="badge bg-primary-subtle text-primary border border-primary-subtle">
            <i class="fa-solid fa-hashtag me-1"></i> Numeric
        </span>
        @break
    @case('text')
        <span class="badge bg-secondary-subtle text-secondary border border-secondary-subtle">
            <i class="fa-solid fa-font me-1"></i> Text
        </span>
        @break
    @case('textarea')
        <span class="badge bg-info-subtle text-info-emphasis border border-info-subtle">
            <i class="fa-solid fa-align-left me-1"></i> Textarea
        </span>
        @break
    @case('select')
        <span class="badge bg-warning-subtle text-warning-emphasis border border-warning-subtle">
            <i class="fa-solid fa-list me-1"></i> Dropdown
        </span>
        @break
    @case('boolean_pos_neg')
        <span class="badge bg-success-subtle text-success border border-success-subtle">
            <i class="fa-solid fa-circle-half-stroke me-1"></i> Pos / Neg
        </span>
        @break
    @default
        <span class="badge bg-light text-dark border">{{ $fieldType }}</span>
@endswitch
