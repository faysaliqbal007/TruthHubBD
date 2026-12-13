<?php
return ['scanner'=>env('CLAMAV_BINARY','clamscan'),'timeout'=>(int)env('CLAMAV_TIMEOUT',60),'claim_retention_days'=>90,'case_retention_days'=>180];
