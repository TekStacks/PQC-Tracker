{{-- Styles the plain HTML of a help text. --}}
<div {{ $attributes->class(['text-sm leading-relaxed text-gray-700 dark:text-gray-300 [&>*+*]:mt-3 [&_h3]:font-semibold [&_h3]:text-gray-900 dark:[&_h3]:text-gray-50 [&>h3]:mt-5 [&_ul]:list-disc [&_ol]:list-decimal [&_ul]:pl-5 [&_ol]:pl-5 [&_li+li]:mt-1 [&_a]:font-medium [&_a]:text-brand-700 dark:[&_a]:text-brand-300 [&_a]:underline']) }}>
    {{ $slot }}
</div>
