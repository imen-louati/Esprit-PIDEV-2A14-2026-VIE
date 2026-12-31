<?php
use App\Controllers\AdminBlogController;
use App\Controllers\AdminCommentController;
use App\Controllers\AdminReactionController;
use App\Controllers\AlimentationController;
use App\Controllers\AnalysesController;
use App\Controllers\AppointmentsController;
use App\Controllers\AuthController;
use App\Controllers\BlogController;
use App\Controllers\CarteController;
use App\Controllers\CommandeController;
use App\Controllers\CommentController;
use App\Controllers\CommunityController;
use App\Controllers\DashboardController;
use App\Controllers\DiagnosticsController;
use App\Controllers\DoctorController;
use App\Controllers\DonationsController;
use App\Controllers\EventsController;
use App\Controllers\GoogleController;
use App\Controllers\MessagesController;
use App\Controllers\PatientController;
use App\Controllers\PaymentController;
use App\Controllers\PaymentWebhookController;
use App\Controllers\PointVenteController;
use App\Controllers\ProcheController;
use App\Controllers\ProfileController;
use App\Controllers\ReactionController;
use App\Controllers\SponsorsController;
use App\Controllers\StockController;
use App\Controllers\UpdatesController;
use App\Controllers\UsersController;

return [
    'home' => [AuthController::class, 'home'],
    'login' => [AuthController::class, 'login'],
    'register' => [AuthController::class, 'register'],
    'logout' => [AuthController::class, 'logout'],
    'forgot-password' => [AuthController::class, 'forgotPassword'],
    'reset-password' => [AuthController::class, 'resetPassword'],

    'dashboard' => [DashboardController::class, 'index'],

    'users' => [UsersController::class, 'index'],
    'users-show' => [UsersController::class, 'show'],
    'users-create' => [UsersController::class, 'create'],
    'users-edit' => [UsersController::class, 'edit'],
    'users-delete' => [UsersController::class, 'delete'],
    'users-status' => [UsersController::class, 'setStatus'],

    'profile' => [ProfileController::class, 'index'],
    'profile-update' => [ProfileController::class, 'update'],
    'profile-password' => [ProfileController::class, 'changePassword'],
    'profile-delete' => [ProfileController::class, 'deleteAccount'],

    'doctor' => [DoctorController::class, 'index'],

    'patient' => [PatientController::class, 'index'],
    'patient-access' => [PatientController::class, 'updateAccess'],
    'patient-access-revoke' => [PatientController::class, 'toggleRevoke'],

    'proche' => [ProcheController::class, 'index'],

    // module Alimentation / Points de vente / Commandes
    'alimentation' => [AlimentationController::class, 'index'],
    'alimentation-save' => [AlimentationController::class, 'save'],
    'alimentation-delete' => [AlimentationController::class, 'delete'],

    'points-vente' => [PointVenteController::class, 'index'],
    'points-vente-save' => [PointVenteController::class, 'save'],
    'points-vente-delete' => [PointVenteController::class, 'delete'],

    'stocks' => [StockController::class, 'index'],
    'stocks-save' => [StockController::class, 'save'],
    'stocks-delete' => [StockController::class, 'delete'],

    'commandes' => [CommandeController::class, 'index'],

    'carte' => [CarteController::class, 'index'],
    'carte-products' => [CarteController::class, 'products'],
    'carte-points' => [CarteController::class, 'points'],
    'carte-nearest' => [CarteController::class, 'nearest'],
    'carte-order' => [CarteController::class, 'order'],

    // Module 6 : Blog & Réaction, Front-Office (lecture publique, écriture patient / proche)
    'blog' => [BlogController::class, 'index'],
    'blog-show' => [BlogController::class, 'show'],
    'blog-create' => [BlogController::class, 'create'],
    'blog-edit' => [BlogController::class, 'edit'],
    'blog-delete' => [BlogController::class, 'delete'],
    'react' => [ReactionController::class, 'react'],
    'comment-create' => [CommentController::class, 'create'],
    'comment-edit' => [CommentController::class, 'edit'],
    'comment-delete' => [CommentController::class, 'delete'],

    // Module 6 : Blog & Réaction, Back-Office (administrateur)
    'admin-blogs' => [AdminBlogController::class, 'index'],
    'admin-blog-show' => [AdminBlogController::class, 'show'],
    'admin-blog-create' => [AdminBlogController::class, 'create'],
    'admin-blog-edit' => [AdminBlogController::class, 'edit'],
    'admin-blog-delete' => [AdminBlogController::class, 'delete'],
    'admin-blog-moderate' => [AdminBlogController::class, 'moderate'],
    'admin-reactions' => [AdminReactionController::class, 'index'],
    'admin-reaction-delete' => [AdminReactionController::class, 'delete'],
    'admin-comments' => [AdminCommentController::class, 'index'],
    'admin-comment-delete' => [AdminCommentController::class, 'delete'],

    // Module 4 : Événements, Sponsors, Dons & Paiement
    'events' => [EventsController::class, 'index'],
    'events-show' => [EventsController::class, 'show'],
    'events-create' => [EventsController::class, 'create'],
    'events-edit' => [EventsController::class, 'edit'],
    'events-delete' => [EventsController::class, 'delete'],
    'events-status' => [EventsController::class, 'setStatus'],
    'events-participants-export' => [EventsController::class, 'participantsExport'],
    'events-participant-remove' => [EventsController::class, 'removeParticipant'],

    'sponsors' => [SponsorsController::class, 'index'],
    'sponsors-create' => [SponsorsController::class, 'create'],
    'sponsors-edit' => [SponsorsController::class, 'edit'],
    'sponsors-delete' => [SponsorsController::class, 'delete'],
    'sponsors-status' => [SponsorsController::class, 'setStatus'],

    'donations' => [DonationsController::class, 'index'],
    'donations-create' => [DonationsController::class, 'create'],
    'donations-delete' => [DonationsController::class, 'delete'],
    'donations-status' => [DonationsController::class, 'setStatus'],
    'donations-sync' => [DonationsController::class, 'sync'],
    'donations-export' => [DonationsController::class, 'export'],

    'community' => [CommunityController::class, 'index'],
    'event-view' => [CommunityController::class, 'show'],
    'event-register' => [CommunityController::class, 'register'],
    'event-unregister' => [CommunityController::class, 'unregister'],
    'event-ics' => [CommunityController::class, 'ics'],
    'event-propose' => [CommunityController::class, 'propose'],
    'event-withdraw' => [CommunityController::class, 'withdraw'],
    'donate' => [CommunityController::class, 'donate'],
    'donate-checkout' => [PaymentController::class, 'checkout'],
    'donate-pay' => [PaymentController::class, 'pay'],
    'payment-return' => [PaymentController::class, 'back'],
    'payment-simulate' => [PaymentController::class, 'simulate'],
    'donation-receipt' => [PaymentController::class, 'receipt'],
    'payment-webhook' => [PaymentWebhookController::class, 'handle'],
    'appointments' => [AppointmentsController::class, 'index'],
    'appointments-create' => [AppointmentsController::class, 'create'],
    'appointments-status' => [AppointmentsController::class, 'setStatus'],
    'appointments-ics' => [AppointmentsController::class, 'ics'],

    'google-connect' => [GoogleController::class, 'connect'],
    'google-callback' => [GoogleController::class, 'callback'],
    'google-disconnect' => [GoogleController::class, 'disconnect'],
    'google-resync' => [GoogleController::class, 'resync'],

    'diagnostics' => [DiagnosticsController::class, 'index'],
    'diagnostics-create' => [DiagnosticsController::class, 'form'],
    'diagnostics-edit' => [DiagnosticsController::class, 'form'],
    'diagnostics-history' => [DiagnosticsController::class, 'history'],
    'diagnostics-compare' => [DiagnosticsController::class, 'compare'],
    'analyses' => [AnalysesController::class, 'index'],
    'analyses-add' => [AnalysesController::class, 'add'],
    'analyses-download' => [AnalysesController::class, 'download'],
    'analyses-delete' => [AnalysesController::class, 'delete'],

    'updates' => [UpdatesController::class, 'index'],
    'updates-create' => [UpdatesController::class, 'create'],

    'messages' => [MessagesController::class, 'index'],
    'messages-start' => [MessagesController::class, 'start'],
    'messages-send' => [MessagesController::class, 'send'],
    'messages-fetch' => [MessagesController::class, 'fetch'],
    'messages-auth' => [MessagesController::class, 'auth'],
];
