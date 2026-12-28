@if ($token->isRevoked())
    <span class="inline-flex rounded-full bg-red-500/15 px-2.5 py-0.5 text-xs font-medium text-red-700 dark:text-red-400">Revoked</span>
@elseif ($token->isExpired())
    <span class="inline-flex rounded-full bg-gray-500/15 px-2.5 py-0.5 text-xs font-medium text-gray-700 dark:text-gray-300">Expired</span>
@else
    <span class="inline-flex rounded-full bg-green-500/15 px-2.5 py-0.5 text-xs font-medium text-green-700 dark:text-green-400">Active</span>
@endif
