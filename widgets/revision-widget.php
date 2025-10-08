<?php
// Widget de révision espacée pour le tableau de bord
require_once 'models/SpacedRepetition.php';

$spacedRep = new SpacedRepetition();
$userId = $_SESSION['user']['id'] ?? 0;

if ($userId > 0) {
    $stats = $spacedRep->getUserStats($userId);
    $settings = $spacedRep->getUserSettings($userId);
    $dueCount = count($spacedRep->getDueCards($userId, 100));
    $newCount = count($spacedRep->getNewCards($userId, $settings['new_cards_per_day']));
}
?>

<div class="bg-gradient-to-br from-purple-500 to-indigo-600 rounded-xl shadow-lg p-6 text-white">
    <div class="flex items-center justify-between mb-4">
        <h3 class="text-xl font-bold flex items-center">
            <i class="fas fa-brain mr-2"></i>
            Révision Espacée
        </h3>
        <span class="bg-white bg-opacity-20 px-3 py-1 rounded-full text-sm">
            <?php echo $stats['days_studied'] ?? 0; ?> jours d'affilée
        </span>
    </div>
    
    <div class="grid grid-cols-2 gap-4 mb-4">
        <div class="bg-white bg-opacity-10 rounded-lg p-3">
            <p class="text-sm opacity-80">À réviser</p>
            <p class="text-2xl font-bold"><?php echo $dueCount ?? 0; ?></p>
        </div>
        <div class="bg-white bg-opacity-10 rounded-lg p-3">
            <p class="text-sm opacity-80">Nouvelles</p>
            <p class="text-2xl font-bold"><?php echo $newCount ?? 0; ?></p>
        </div>
    </div>
    
    <div class="mb-4">
        <div class="flex justify-between text-sm mb-1">
            <span>Objectif quotidien</span>
            <span><?php echo $stats['cards_today'] ?? 0; ?> / <?php echo $settings['daily_goal'] ?? 20; ?></span>
        </div>
        <div class="w-full bg-white bg-opacity-20 rounded-full h-2">
            <?php 
            $progress = ($settings['daily_goal'] > 0) 
                ? min(100, ($stats['cards_today'] / $settings['daily_goal']) * 100) 
                : 0;
            ?>
            <div class="bg-white h-2 rounded-full transition-all duration-500" 
                 style="width: <?php echo $progress; ?>%"></div>
        </div>
    </div>
    
    <?php if ($dueCount > 0 || $newCount > 0): ?>
    <a href="revision-cards.php" class="block w-full bg-white text-purple-600 py-3 rounded-lg text-center font-semibold hover:bg-opacity-90 transition-all transform hover:scale-105">
        <i class="fas fa-play mr-2"></i>
        Commencer la révision
    </a>
    <?php else: ?>
    <div class="bg-white bg-opacity-10 rounded-lg p-3 text-center">
        <i class="fas fa-check-circle text-2xl mb-2"></i>
        <p class="text-sm">Toutes les révisions terminées pour aujourd'hui !</p>
    </div>
    <?php endif; ?>
    
    <div class="mt-4 pt-4 border-t border-white border-opacity-20">
        <div class="flex justify-between text-sm">
            <span class="opacity-80">Total de cartes</span>
            <span class="font-semibold"><?php echo $stats['total_cards'] ?? 0; ?></span>
        </div>
        <div class="flex justify-between text-sm mt-1">
            <span class="opacity-80">Taux de rétention</span>
            <span class="font-semibold"><?php echo round($stats['retention_rate'] ?? 0); ?>%</span>
        </div>
    </div>
</div>
