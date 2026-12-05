<?php

use App\eraCms\Mcp\EraCmsServer;
use Laravel\Mcp\Facades\Mcp;

Mcp::local('eracms', EraCmsServer::class);
