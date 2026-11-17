<?php

if (! function_exists('toast')) {
    /**
     * Encola una notificación para la próxima vista (resources/views/partials/toasts.blade.php).
     *
     * @param  string  $type  success | error | info | warning
     */
    function toast(string $message, string $type = 'success'): void
    {
        $toasts = session('toasts', []);
        $toasts[] = ['type' => $type, 'message' => $message];

        session()->flash('toasts', $toasts);
    }
}
