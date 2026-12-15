<?php

namespace App\Helpers;

use Exception;
use Illuminate\Support\Facades\Storage;

class Utils
{
    /**
     * @author Kevin Ridgway
     * @return string
     */
    public static function getCurrentGitBranch(): string
    {
        try {
            $stringfromfile = Storage::disk('git')->get('HEAD');
            $firstLine = explode("\n", $stringfromfile)[0]; //get the string from the array
            $explodedstring = explode("/", $firstLine, 3); //seperate out by the "/" in the string
            $branchname = $explodedstring[2]; //get the one that is always the branch name
            return $branchname; //show it on the page
            } catch (Exception $e) {
            report($e);
            return "";
        }
    }
}
