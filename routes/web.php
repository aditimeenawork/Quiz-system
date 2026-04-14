<?php

use App\Http\Controllers\Admin\QuestionController;
use App\Http\Controllers\Admin\QuizController;
use App\Http\Controllers\LoginPageController;
use App\Http\Controllers\UserQuizController;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return view('landing');
})->name('landing');

Route::get('/admin/login', [LoginPageController::class, 'admin'])->name('admin.login');
Route::post('/admin/login', [LoginPageController::class, 'submitAdmin'])->name('admin.login.submit');
Route::post('/admin/logout', [LoginPageController::class, 'logoutAdmin'])->name('admin.logout');
Route::get('/user/login', [LoginPageController::class, 'user'])->name('user.login');
Route::post('/user/login', [LoginPageController::class, 'submitUser'])->name('user.login.submit');
Route::post('/user/logout', [LoginPageController::class, 'logoutUser'])->name('user.logout');

Route::get('/profile', [UserQuizController::class, 'profile'])->name('user.profile');
Route::get('/quizzes', [UserQuizController::class, 'index'])->name('quizzes.index');
Route::get('/quizzes/{quiz}', [UserQuizController::class, 'show'])->name('quizzes.show');
Route::post('/quizzes/{quiz}/submit', [UserQuizController::class, 'submit'])->name('quizzes.submit');
Route::get('/quiz-attempts/{attempt}/result', [UserQuizController::class, 'result'])->name('quiz.result');

Route::prefix('admin')->name('admin.')->group(function (): void {
    Route::resource('quizzes', QuizController::class);
    Route::resource('quizzes.questions', QuestionController::class)->except(['index', 'show']);
});
