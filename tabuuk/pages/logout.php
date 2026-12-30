<?php
if (is_post()) {
    logout();
}
go('login');
