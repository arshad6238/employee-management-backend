<?php
class AccessHelper {
    public static function adminOnly()
    {
        if (Yii::app()->user->getState('role') !== 'admin') {
            throw new CHttpException(403);
        }
    }
}