

<?php
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\UserController;

Route::options('/{any}', function() {
    return response()->json([], 200);
})->where('any', '.*');

Route::post('/login', [UserController::class, 'apiLogin']);
Route::post('/register', [UserController::class, 'apiRegister']);
?>