<?php
if (is_post()) {
    audit('signed out');
    logout();
}
go('login');
