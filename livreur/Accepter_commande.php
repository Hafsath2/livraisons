<?php 
session_start();
 include('../includes/config.php');

 $id=$_GET['id'];
 if($id){
  $Requet_modifier=$pdo->prepare('UPDATE `COMMANDE` SET `Statut`="en cours",`Id_Livreur`=? WHERE `Id_Commande`=?;');
  //Recuperation de l'identifiant du livreur
  $Requet_recuperation_id=$pdo->prepare('SELECT `Id_Livreur` FROM `Livreur` WHERE `Id_Utilisateur`=?;');
  $Requet_recuperation_id->execute(array($_SESSION['user_id']));
  $resultat_recuperation=$Requet_recuperation_id->fetch();
  //Execution de la requete de modification
   $Requet_modifier->execute(array( $resultat_recuperation['Id_Livreur'] , $id));

   header('Location:dashboard_livreur.php');

 // echo(var_dump($_SESSION['user_id']));
 } else{
    header('Location:dashboard_livreur.php');
        
}

?>