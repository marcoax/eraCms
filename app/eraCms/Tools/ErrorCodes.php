<?php

namespace App\eraCms\Tools;

abstract class ErrorCodes
{
    const int GenericError = 100;

    const int AuthUnauthorized = 10;

    const int UserUnauthorized = 11;

    const int InvalidParameters = 20;

    const int EmailAlreadyUsed = 21;

    const int EmailInvalidFormat = 22;

    const int WrongOldPassword = 23;

    const int PasswordInvalidFormat = 24;

    const int DataNotFound = 25;

    const int MediaNotFound = 26;

    const int MediaInUse = 27;
}
