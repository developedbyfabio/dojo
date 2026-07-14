<?php

return [
    // O sandbox não tem vendor/ próprio, então não há auto-discovery de pacotes:
    // registramos explicitamente só o que os exercícios precisam.
    Livewire\LivewireServiceProvider::class,
    Sandbox\SandboxServiceProvider::class,
];
