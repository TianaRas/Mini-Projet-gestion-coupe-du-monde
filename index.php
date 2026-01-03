<?php
/**
 * WORLD CUP MANAGER 2026 - FULL ENGINE
 * Logique JSON + Interface Interactive
 */

class WorldCupEngine {
    private $f_equipes = 'data/equipes.json';
    private $f_matchs  = 'data/matchs.json';
    private $f_phases  = 'data/phases.json';

    public function load($f) { return json_decode(file_get_contents($f), true) ?: []; }
    public function save($f, $d) { file_put_contents($f, json_encode($d, JSON_PRETTY_PRINT)); }

    public function initPoule() {
        $eqs = $this->load($this->f_equipes);
        $matchs = [];
        $grps = ['A','B','C','D','E','F','G','H'];
        foreach($grps as $g) {
            $p = array_values(array_filter($eqs, function($e) use ($g){ return isset($e['groupe']) && $e['groupe']==$g; }));
            for($i=0; $i<count($p); $i++) {
                for($j=$i+1; $j<count($p); $j++) {
                    $matchs[] = ["id"=>uniqid(),"grp"=>$g,"eA"=>$p[$i]['nom'],"eB"=>$p[$j]['nom'],"sA"=>null,"sB"=>null];
                }
            }
        }
        $this->save($this->f_matchs, $matchs);
        $this->save($this->f_phases, []);
    }

    public function simulerToutPoule() {
        $ms = $this->load($this->f_matchs);
        foreach ($ms as &$m) { $m['sA'] = rand(0,4); $m['sB'] = rand(0,4); }
        $this->save($this->f_matchs, $ms);
    }

    public function simulerToutPhases() {
        $ms = $this->load($this->f_phases);
        foreach ($ms as &$m) {
            if (!empty($m['eA']) && !empty($m['eB']) && $m['eB'] != "???" && $m['sA'] === null) {
                $m['sA'] = rand(0,3); $m['sB'] = rand(0,3);
                if ($m['sA'] === $m['sB']) { $m['tA'] = rand(4,5); $m['tB'] = ($m['tA']==5)?rand(3,4):5; }
            }
        }
        $this->save($this->f_phases, $ms);
    }

    public function getClassement($g) {
        $ms = $this->load($this->f_matchs); $res = [];
        foreach($ms as $m) {
            if($m['grp'] !== $g) continue;
            foreach(['eA','eB'] as $e) if(!isset($res[$m[$e]])) $res[$m[$e]] = ['nom'=>$m[$e],'pts'=>0,'bp'=>0,'bc'=>0];
            if($m['sA'] === null) continue;
            $res[$m['eA']]['bp'] += $m['sA']; $res[$m['eA']]['bc'] += $m['sB'];
            $res[$m['eB']]['bp'] += $m['sB']; $res[$m['eB']]['bc'] += $m['sA'];
            if($m['sA'] > $m['sB']) $res[$m['eA']]['pts'] += 3;
            elseif($m['sA'] < $m['sB']) $res[$m['eB']]['pts'] += 3;
            else { $res[$m['eA']]['pts']+=1; $res[$m['eB']]['pts']+=1; }
        }
        usort($res, function($a,$b){ return $b['pts'] <=> $a['pts'] ?: ($b['bp']-$b['bc']) <=> ($a['bp']-$a['bc']); });
        return $res;
    }

    public function genererHuitiemes() {
        $grps = ['A','B','C','D','E','F','G','H']; $q = [];
        foreach($grps as $g) { $cl = $this->getClassement($g); $q[$g] = ['1'=>$cl[0]['nom'], '2'=>$cl[1]['nom']]; }
        $h = [
            ["id"=>"H1","eA"=>$q['A']['1'],"eB"=>$q['B']['2'],"sA"=>null,"sB"=>null,"tA"=>0,"tB"=>0,"step"=>"8ème"],
            ["id"=>"H2","eA"=>$q['C']['1'],"eB"=>$q['D']['2'],"sA"=>null,"sB"=>null,"tA"=>0,"tB"=>0,"step"=>"8ème"],
            ["id"=>"H3","eA"=>$q['E']['1'],"eB"=>$q['F']['2'],"sA"=>null,"sB"=>null,"tA"=>0,"tB"=>0,"step"=>"8ème"],
            ["id"=>"H4","eA"=>$q['G']['1'],"eB"=>$q['H']['2'],"sA"=>null,"sB"=>null,"tA"=>0,"tB"=>0,"step"=>"8ème"],
            ["id"=>"H5","eA"=>$q['B']['1'],"eB"=>$q['A']['2'],"sA"=>null,"sB"=>null,"tA"=>0,"tB"=>0,"step"=>"8ème"],
            ["id"=>"H6","eA"=>$q['D']['1'],"eB"=>$q['C']['2'],"sA"=>null,"sB"=>null,"tA"=>0,"tB"=>0,"step"=>"8ème"],
            ["id"=>"H7","eA"=>$q['F']['1'],"eB"=>$q['E']['2'],"sA"=>null,"sB"=>null,"tA"=>0,"tB"=>0,"step"=>"8ème"],
            ["id"=>"H8","eA"=>$q['H']['1'],"eB"=>$q['G']['2'],"sA"=>null,"sB"=>null,"tA"=>0,"tB"=>0,"step"=>"8ème"]
        ];
        $this->save($this->f_phases, $h);
    }

    public function genererTourSuivant($codeSource, $codeCible, $nomEtape) {
        $phases = $this->load($this->f_phases);
        $matchsSource = array_values(array_filter($phases, function($p) use ($codeSource) { return strpos($p['id'], $codeSource) !== false; }));
        $paires = array_chunk($matchsSource, 2);
        foreach ($paires as $index => $paire) {
            $idMatch = $codeCible . ($index + 1);
            $v1 = $this->getWinner($paire[0]);
            $v2 = isset($paire[1]) ? $this->getWinner($paire[1]) : "???";
            $exists = false;
            foreach($phases as &$p) { if($p['id'] == $idMatch) { $p['eA']=$v1; $p['eB']=$v2; $exists=true; } }
            if(!$exists) $phases[] = ["id"=>$idMatch,"eA"=>$v1,"eB"=>$v2,"sA"=>null,"sB"=>null,"tA"=>0,"tB"=>0,"step"=>$nomEtape];
        }
        $this->save($this->f_phases, $phases);
    }

    private function getWinner($m) {
        if($m['sA'] === null) return "Vainqueur ".$m['id'];
        return ($m['sA'] > $m['sB'] || ($m['sA']==$m['sB'] && $m['tA'] > $m['tB'])) ? $m['eA'] : $m['eB'];
    }

    public function updateScore($id, $sA, $sB, $tA, $tB, $type) {
        $f = ($type=='poule') ? $this->f_matchs : $this->f_phases;
        $ms = $this->load($f);
        foreach($ms as &$m) { if($m['id']==$id) { $m['sA']=(int)$sA; $m['sB']=(int)$sB; $m['tA']=(int)$tA; $m['tB']=(int)$tB; } }
        $this->save($f, $ms);
    }
}

$wm = new WorldCupEngine();
$action = $_GET['a'] ?? '';
if($action) {
    if($action=='init') $wm->initPoule();
    if($action=='sim_p') $wm->simulerToutPoule();
    if($action=='gen_h') $wm->genererHuitiemes();
    if($action=='gen_q') $wm->genererTourSuivant('H', 'Q', 'Quart de finale');
    if($action=='gen_s') $wm->genererTourSuivant('Q', 'S', 'Demi-finale');
    if($action=='gen_f') $wm->genererTourSuivant('S', 'F', 'GRANDE FINALE');
    if($action=='sim_f') $wm->simulerToutPhases();
    if($action=='up_p') $wm->updateScore($_POST['id'], $_POST['sA'], $_POST['sB'], 0, 0, 'poule');
    if($action=='up_f') $wm->updateScore($_POST['id'], $_POST['sA'], $_POST['sB'], $_POST['tA'], $_POST['tB'], 'final');
    header("Location: index.php?success=1"); exit;
}
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>WC 2026 - Management Pro</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/animate.css/4.1.1/animate.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;600;800&display=swap" rel="stylesheet">
    
    <style>
        :root { --main-red: #8A1538; --wc-gold: #EEBA2B; --soft-bg: #f8fafc; }
        body { font-family: 'Poppins', sans-serif; background: var(--soft-bg); }
        .hero { background: var(--main-red); color: white; padding: 2rem 0; border-bottom: 5px solid var(--wc-gold); }
        .sticky-steps { position: sticky; top: 15px; z-index: 1000; background: rgba(255,255,255,0.9); backdrop-filter: blur(8px); border-radius: 50px; border: 1px solid #ddd; padding: 10px; box-shadow: 0 4px 20px rgba(0,0,0,0.08); }
        .card-group-box { background: white; border-radius: 18px; border: none; overflow: hidden; transition: 0.3s; box-shadow: 0 4px 6px rgba(0,0,0,0.02); }
        .card-group-box:hover { transform: translateY(-5px); box-shadow: 0 10px 20px rgba(0,0,0,0.08); }
        .group-title { background: var(--main-red); color: white; text-align: center; padding: 8px; font-weight: 600; letter-spacing: 1px; }
        .score-input { width: 45px; text-align: center; border: 1px solid #ddd; border-radius: 6px; font-weight: bold; }
        .btn-step { border-radius: 20px; font-weight: 600; font-size: 0.85rem; padding: 6px 15px; }
        .phase-card { background: white; border-left: 5px solid var(--wc-gold); border-radius: 12px; }
        .champ-banner { background: linear-gradient(45deg, var(--main-red), #5a0d24); color: white; border-radius: 20px; padding: 30px; border: 3px solid var(--wc-gold); }
    </style>
</head>
<body>

<header class="hero text-center mb-4">
    <h1 class="animate__animated animate__fadeInDown"><i class="fa-solid fa-trophy"></i> WORLD CUP 2026</h1>
    <p class="mb-0 opacity-75 text-uppercase fw-bold">Management System Edition</p>
</header>

<div class="container-fluid px-lg-5">
    
    <div class="sticky-steps d-flex justify-content-center flex-wrap gap-2 mb-5">
        <a href="?a=init" class="btn btn-danger btn-step"><i class="fa-solid fa-power-off"></i> 1. Reset</a>
        <a href="?a=sim_p" class="btn btn-primary btn-step"><i class="fa-solid fa-dice"></i> 2. Simuler Poules</a>
        <a href="?a=gen_h" class="btn btn-warning btn-step"><i class="fa-solid fa-sitemap"></i> 3. 8èmes</a>
        <a href="?a=gen_q" class="btn btn-dark btn-step"><i class="fa-solid fa-list-check"></i> 4. Quarts</a>
        <a href="?a=gen_s" class="btn btn-dark btn-step"><i class="fa-solid fa-list-check"></i> 5. Demis</a>
        <a href="?a=gen_f" class="btn btn-dark btn-step"><i class="fa-solid fa-crown"></i> 6. Finale</a>
        <button onclick="confirmSimulate()" class="btn btn-success btn-step ms-lg-3"><i class="fa-solid fa-wand-magic-sparkles"></i> Simuler Matchs</button>
    </div>

    <div class="row">
        <div class="col-lg-7">
            <h4 class="mb-4 d-flex align-items-center"><i class="fa-solid fa-table-cells me-2 text-danger"></i> CLASSEMENT DES GROUPES</h4>
            <div class="row">
                <?php foreach(['A','B','C','D','E','F','G','H'] as $g): ?>
                <div class="col-md-6 mb-4 animate__animated animate__fadeInUp">
                    <div class="card-group-box shadow-sm">
                        <div class="group-title">GROUPE <?= $g ?></div>
                        <div class="p-3">
                            <?php foreach($wm->load('data/matchs.json') as $m): if($m['grp']==$g): ?>
                            <form action="?a=up_p" method="post" class="d-flex align-items-center gap-2 mb-2 pb-2 border-bottom border-light">
                                <input type="hidden" name="id" value="<?= $m['id']?>">
                                <span class="small flex-grow-1 fw-bold"><?= $m['eA']?> / <?= $m['eB']?></span>
                                <input type="number" name="sA" value="<?= $m['sA']?>" class="score-input">
                                <input type="number" name="sB" value="<?= $m['sB']?>" class="score-input">
                                <button class="btn btn-sm btn-outline-success border-0"><i class="fa-solid fa-circle-check"></i></button>
                            </form>
                            <?php endif; endforeach; ?>
                            
                            <table class="table table-sm mt-3 mb-0 small text-center">
                                <thead class="table-dark"><tr><th>Nation</th><th>Pts</th><th>Diff</th></tr></thead>
                                <tbody>
                                    <?php foreach($wm->getClassement($g) as $cl): ?>
                                    <tr><td class="text-start fw-bold"><?= $cl['nom']?></td><td><?= $cl['pts']?></td><td><?= $cl['bp']-$cl['bc']?></td></tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>
        </div>

        <div class="col-lg-5">
            <h4 class="mb-4 d-flex align-items-center"><i class="fa-solid fa-diagram-next me-2 text-warning"></i> PHASE FINALE</h4>
            
            <?php 
            $ph = $wm->load('data/phases.json');
            foreach($ph as $f) {
                if($f['id'] == 'F1' && $f['sA'] !== null) {
                    $champ = ($f['sA'] > $f['sB'] || ($f['sA']==$f['sB'] && $f['tA'] > $f['tB'])) ? $f['eA'] : $f['eB'];
                    echo "<div class='champ-banner text-center shadow mb-4 animate__animated animate__zoomIn'>
                            <h2 class='fw-bold mb-0 text-warning'><i class='fa-solid fa-star'></i> WINNER <i class='fa-solid fa-star'></i></h2>
                            <h1 class='display-4 fw-black'>$champ</h1>
                          </div>";
                }
            }
            ?>

            <div class="phases-stack">
                <?php if(!$ph) echo "<div class='alert alert-light border border-dashed text-center p-5'>L'arbre s'affichera ici à l'étape 3.</div>"; ?>
                
                <?php foreach(array_reverse($ph) as $p): ?>
                <div class="card p-3 shadow-sm phase-card mb-3 animate__animated animate__slideInRight">
                    <div class="d-flex justify-content-between align-items-center mb-3">
                        <span class="badge bg-danger rounded-pill px-3"><?= $p['step']?></span>
                        <span class="small fw-bold text-muted"><?= $p['id']?></span>
                    </div>
                    <form action="?a=up_f" method="post">
                        <input type="hidden" name="id" value="<?= $p['id']?>">
                        <div class="d-flex justify-content-between align-items-center mb-2">
                            <span class="fw-bold"><i class="fa-solid fa-flag me-2 text-muted"></i><?= $p['eA'] ?></span>
                            <input type="number" name="sA" value="<?= $p['sA']?>" class="score-input bg-light border-0 shadow-sm">
                        </div>
                        <div class="d-flex justify-content-between align-items-center mb-3">
                            <span class="fw-bold"><i class="fa-solid fa-flag me-2 text-muted"></i><?= $p['eB'] ?></span>
                            <input type="number" name="sB" value="<?= $p['sB']?>" class="score-input bg-light border-0 shadow-sm">
                        </div>
                        
                        <?php if($p['eB'] != "???"): ?>
                        <div class="row g-2 align-items-center border-top pt-3">
                            <div class="col-4 small text-muted text-uppercase fw-bold">TAB :</div>
                            <div class="col-2"><input type="number" name="tA" value="<?= $p['tA']?>" class="score-input bg-warning-subtle" placeholder="A"></div>
                            <div class="col-2"><input type="number" name="tB" value="<?= $p['tB']?>" class="score-input bg-warning-subtle" placeholder="B"></div>
                            <div class="col-4"><button class="btn btn-sm btn-dark w-100 fw-bold">SAVE</button></div>
                        </div>
                        <?php endif; ?>
                    </form>
                </div>
                <?php endforeach; ?>
            </div>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
<script>
    const urlParams = new URLSearchParams(window.location.search);
    if (urlParams.has('success')) {
        Swal.fire({ icon: 'success', title: 'Action confirmée !', toast: true, position: 'top-end', showConfirmButton: false, timer: 2000 });
    }

    function confirmSimulate() {
        Swal.fire({
            title: 'Simulation automatique',
            text: "Remplir les scores des matchs de cette phase ?",
            icon: 'info',
            showCancelButton: true,
            confirmButtonColor: '#198754',
            confirmButtonText: 'Lancer',
            cancelButtonText: 'Annuler'
        }).then((result) => { if (result.isConfirmed) window.location.href = '?a=sim_f'; });
    }
</script>

</body>
</html>