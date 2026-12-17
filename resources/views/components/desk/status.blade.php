@props(['status'])
<x-ops.badge :tone="$status->tone()" :icon="$status->icon()" :label="$status->label()" />
