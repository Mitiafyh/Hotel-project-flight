1. ON DELETE CASCADE : Supprime automatiquement les enregistrements enfants lorsqu'on supprime l'enregistrement parent.

2. ON DELETE SET NULL : Met la clé étrangère de l'enregistrement enfant à NULL lorsqu'on supprime l'enregistrement parent.

3. ON DELETE SET DEFAULT : Remplace la clé étrangère de l'enregistrement enfant par sa valeur par défaut lorsqu'on supprime l'enregistrement parent.

4. ON DELETE RESTRICT : Empêche la suppression de l'enregistrement parent tant qu'il existe des enregistrements enfants qui lui sont associés.

5. ON DELETE NO ACTION : Empêche la suppression de l'enregistrement parent si elle entraîne une violation de la contrainte de clé étrangère au moment de sa vérification.