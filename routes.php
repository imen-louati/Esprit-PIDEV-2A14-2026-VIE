<?php
use App\Controllers\AdminBlogController;
use App\Controllers\AdminCommentController;
use App\Controllers\AdminReactionController;
use App\Controllers\AlertController;
use App\Controllers\AuthController;
use App\Controllers\BlogController;
use App\Controllers\CommentController;
use App\Controllers\DashboardController;
use App\Controllers\DoctorController;
use App\Controllers\PatientController;
use App\Controllers\ProcheController;
use App\Controllers\ProfileController;
use App\Controllers\ReactionController;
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

    // Module 6 : Blog & Réaction, Front-Office (lecture publique, écriture patient / proche)
    'blog' => [BlogController::class, 'index'],
    'blog-show' => [BlogController::class, 'show'],
    'blog-create' => [BlogController::class, 'create'],
    'blog-edit' => [BlogController::class, 'edit'],
    'blog-delete' => [BlogController::class, 'delete'],
    'blog-audio' => [BlogController::class, 'audio'],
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
    'admin-blog-compare' => [AdminBlogController::class, 'compare'],
    'admin-reactions' => [AdminReactionController::class, 'index'],
    'admin-reaction-delete' => [AdminReactionController::class, 'delete'],
    'admin-comments' => [AdminCommentController::class, 'index'],
    'admin-comment-delete' => [AdminCommentController::class, 'delete'],

    // Module 6 : signalements de soutien (administrateur + médecins habilités)
    'alerts' => [AlertController::class, 'index'],
    'alert-show' => [AlertController::class, 'show'],
    'alert-update' => [AlertController::class, 'update'],
    'alert-scan' => [AlertController::class, 'scan'],
    'alert-access' => [AlertController::class, 'access'],
];
