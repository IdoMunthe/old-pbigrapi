<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;

use App\Http\Requests;

use JWTAuth;
use JWTFactory;
use Tymon\JWTAuth\Exceptions\JWTException;
use Tymon\JWTAuth\Exceptions\TokenExpiredException;
use Tymon\JWTAuth\Exceptions\TokenInvalidException;

class JAuthController extends Controller
{
    //Creating a Token based on the users credentials
    public function authenticate(Request $request){
        // grab credentials from the request
        $credentials = $request->only('email', 'password');

        try {
            // attempt to verify the credentials and create a token for the user
            if (! $token = JWTAuth::attempt($credentials)) {
                return response()->json(['error' => 'invalid_credentials'], 401);
            }
        } catch (JWTException $e) {
            // something went wrong whilst attempting to encode the token
            return response()->json(['error' => 'could_not_create_token'], 500);
        }

        //with Custom Claims (Optional)
        //$customClaims = ['foo' => 'bar', 'baz' => 'bob'];
        //JWTAuth::attempt($credentials, $customClaims);
        //(Optional)

        // all good so return the token
        return response()->json(compact('token'));
    }

    //Creating a Token based on a user object
    public function authenticate2(Request $request){
        $user = User::first();
        $token = JWTAuth::fromUser($user);

        //With Custom Claims (Optional)
        //$customClaims = ['foo' => 'bar', 'baz' => 'bob'];
        //JWTAuth::fromUser($user, $customClaims);
        //(Optional)

        return response()->json($token);
    }

    //Creating a Token based on anything you like (?)
    public function makeToken(){
        $tokens = array();

        $customClaims = ['foo' => 'bar', 'baz' => 'bob'];
        $payload = JWTFactory::make($customClaims);
        // OR
        // add a custom claim with a key of `foo` and a value of ['bar' => 'baz']
        $payload2 = JWTFactory::sub(123)->aud('foo')->foo(['bar' => 'baz'])->make();

        $token = JWTAuth::encode($payload);
        $token2 = JWTAUTH::encode($payload2);

        $tokens["token"] = $token;
        $tokens["token2"] = $token2;
        return response()->json($tokens);
    }

    //Retreiving the Authenticated user from a token
    public function getAuthenticatedUser()
    {
        try {
            if (! $user = JWTAuth::parseToken()->authenticate()) {
                return response()->json(['user_not_found'], 404);
            }
        } catch (TokenExpiredException $e) {
            return response()->json(['token_expired'], $e->getStatusCode());
        } catch (TokenInvalidException $e) {
            return response()->json(['token_invalid'], $e->getStatusCode());
        } catch (JWTException $e) {

            return response()->json(['token_absent'], $e->getStatusCode());
        }
        // the token is valid and we have found the user via the sub claim
        return response()->json(compact('user'));
    }
}
