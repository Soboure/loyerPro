# Se repérer dans le code

## Le trajet d'un loyer

1. **Bail créé** : `Livewire/Leases/Create` appelle `LeaseManager::start()`. Le logement devient occupé, les échéances sont créées et le locataire reçoit un message de bienvenue.
2. **Le 1er du mois** : `loyers:echeances` crée l'échéance de chaque bail (`DueGenerator`).
3. **Chaque jour à 8 h** : `loyers:rappels` marque les retards et envoie les rappels (`RentMessages::daily()`).
4. **Le locataire paie**, de trois façons :
   - espèces ou MoMo saisi par le propriétaire : `PaymentRecorder::record()` ;
   - MoMo déclaré par le locataire (`Livewire/Pay/LeasePayment`), puis confirmé par le propriétaire : `PaymentRecorder::confirm()` ;
   - paiement en ligne : le fournisseur appelle `PaymentWebhookController`, puis `PaymentRecorder::settleGatewayPayment()`.
5. **Paiement confirmé** : l'événement `PaymentConfirmed` prépare le PDF (`GenerateReceiptPdf`) et envoie les messages (`SendPaymentMessages`).

## Je veux changer…

| Quoi | Où |
|---|---|
| L'inscription et la connexion | `app/Livewire/Auth/` |
| Les codes SMS à l'inscription | `AUTH_OTP` dans `.env`, `app/Services/OtpService.php` |
| Le fournisseur SMS | `SMS_DRIVER` dans `.env`, `app/Services/Sms/` |
| Les prix, limites et textes des forfaits | `app/Services/Billing/Plans.php` |
| Le paiement des abonnements (SasPay) | `app/Services/Billing/SubscriptionManager.php` |
| La page où l'on paie son abonnement | `app/Livewire/SubscriptionPay.php` |
| La page « Paiement réussi » après un abonnement | `app/Livewire/SubscriptionReturn.php` |
| Une passerelle (FedaPay, KKiaPay, SasPay) | `app/Services/Payments/` |
| Le texte des messages WhatsApp | `config/whatsapp.php` |
| Le moment où ils partent | `app/Services/Notifications/RentMessages.php` |
| Les horaires automatiques et les commandes | `routes/console.php` |
| Les adresses des pages | `routes/web.php` |
| Qui a le droit de faire quoi | `app/Policies/` |
| Le PDF du reçu | `resources/views/pdf/receipt.blade.php` |
| L'affichage des montants et des mois | `app/Support/Format.php` |
| Les numéros de téléphone et les pays | `app/Support/PhoneNumber.php` |
| Les couleurs | `resources/css/app.css`, et `config/theme.php` pour les PDF |
| La page d'accueil | `resources/views/landing.blade.php` |

Chaque page connectée a une classe dans `app/Livewire/` et une vue du même nom dans `resources/views/livewire/`.

## Règles à respecter

- **Isolation** : chaque table métier a un `owner_id`, et `OwnerScope` filtre tout seul sur l'utilisateur connecté. `withoutGlobalScopes()` enlève ce filtre : à n'utiliser que dans une tâche, un webhook ou une page à lien signé, en vérifiant soi-même le propriétaire.
- **Argent** : les montants sont des entiers en FCFA. Un paiement passe toujours par `PaymentRecorder` (ou `LeaseManager` pour les mois d'avance), jamais par un `update()` direct.
- **Webhooks** : on relit toujours le statut chez le fournisseur, et le même webhook reçu deux fois ne compte qu'une fois.
- **Codes en base** : en anglais (`paid`, `overdue`…), avec leur libellé français dans `app/Enums/`.
