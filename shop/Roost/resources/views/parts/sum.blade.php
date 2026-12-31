{{-- One line of a sum. $name, $value, $big --}}
<div @class(['flex justify-between gap-4 tabular-nums', 'text-lg font-bold' => $big ?? false, 'text-sm' => ! ($big ?? false)])><dt @class(['text-muted-foreground' => ! ($big ?? false)])><bdi>{{ $name }}</bdi></dt><dd class="text-end"><bdi>{{ $value }}</bdi></dd></div>
