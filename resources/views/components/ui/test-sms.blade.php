{{-- Serveur de test (SMS_DRIVER=screen) : affiche le SMS simulé à la place d'un vrai envoi. --}}
@if (session('test_sms'))
    <div class="mb-4 rounded-xl border-2 border-dashed border-amber-400 bg-amber-50 p-3 text-sm text-amber-900" role="status">
        <p class="font-semibold">Mode test : SMS non envoyé</p>
        <p class="mt-1">{{ session('test_sms') }}</p>
    </div>
@endif
