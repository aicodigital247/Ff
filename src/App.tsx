import { useState, useEffect } from 'react';
import { 
  Code, ShieldCheck, Database, Play, User, 
  Terminal, Copy, Check, ChevronRight, Wallet, 
  Users, Trophy, ExternalLink, RefreshCw, Key, 
  Crosshair, DollarSign, ArrowUpRight, ArrowDownLeft, 
  ShieldAlert, Sparkles, Building, Lock, LockOpen 
} from 'lucide-react';
import { sourceFiles, MySqlSchema, SourceFile } from './data';

// Definition of simulated state models
interface MockUser {
  id: number;
  username: string;
  email: string;
  freefire_id: string;
  whatsapp: string;
  balance: number;
  role: 'player' | 'admin';
}

interface MockTournament {
  id: number;
  title: string;
  prize_pool: number;
  entry_fee: number;
  max_slots: number;
  slots_taken: number;
  status: 'open' | 'active' | 'completed';
  start_time: string;
  rules: string;
}

interface MockMatch {
  id: number;
  tournament_id: number;
  round: number;
  match_order: number;
  player_1: MockUser | null;
  player_2: MockUser | null;
  room_id: string;
  room_password: string;
  winner_id: number | null;
  score: string;
  status: 'pending' | 'completed';
  details?: string;
}

interface MockWithdrawal {
  id: number;
  user_id: number;
  username: string;
  email: string;
  amount: number;
  payment_method: string;
  payment_details: string;
  status: 'pending' | 'completed';
  created_at: string;
}

interface MockTransaction {
  id: number;
  user_id: number;
  amount: number;
  tx_type: 'deposit' | 'withdrawal' | 'withdrawal_payout' | 'entry_fee' | 'prize_payout';
  details: string;
  created_at: string;
}

export default function App() {
  // Navigation Tabs: 'explorer' | 'simulator' | 'db'
  const [activeTab, setActiveTab] = useState<'explorer' | 'simulator' | 'db'>('simulator');
  
  // Exporter choices
  const [selectedCategory, setSelectedCategory] = useState<'all' | 'config' | 'controllers' | 'models' | 'public' | 'admin'>('all');
  const [selectedSource, setSelectedSource] = useState<SourceFile>(sourceFiles[0]);
  const [copiedCode, setCopiedCode] = useState(false);
  const [copiedSchema, setCopiedSchema] = useState(false);

  // --- SIMULATED DATA STATES ---
  const [users, setUsers] = useState<MockUser[]>([
    { id: 1, username: 'anthony_booyah', email: 'anthonycyril321432@gmail.com', freefire_id: '87439201', whatsapp: '+12349811', balance: 45.00, role: 'player' },
    { id: 2, username: 'fire_squad', email: 'firesquad_elite@gmail.com', freefire_id: '39420811', whatsapp: '+55419999', balance: 25.00, role: 'player' },
    { id: 3, username: 'arena_grandmaster', email: 'grandmaster@booyah.co', freefire_id: '99999999', whatsapp: '+99999999', balance: 1000.00, role: 'admin' },
  ]);

  const [activeUser, setActiveUser] = useState<MockUser>(users[0]);

  const [tournaments, setTournaments] = useState<MockTournament[]>([
    { id: 101, title: 'CS Clash Masters: Season 1', prize_pool: 150.00, entry_fee: 10.00, max_slots: 4, slots_taken: 2, status: 'open', start_time: '2026-06-25 18:00', rules: "Standard 1v1 Clash Squad regulations.\r\nDouble-barrel custom weapons prohibited.\r\nProof of result via Booyah screenshot required." },
    { id: 102, title: 'Solo Desert Eagle Showdown', prize_pool: 50.00, entry_fee: 0.00, max_slots: 8, slots_taken: 3, status: 'open', start_time: '2026-06-27 14:00', rules: "One tap matches.\r\nMap: Bermuda Desert Arena.\r\nOnly Desert Eagle firing modes permitted." },
    { id: 103, title: 'Weekend Squad Championship', prize_pool: 500.00, entry_fee: 25.00, max_slots: 16, slots_taken: 16, status: 'active', start_time: '2026-06-21 20:00', rules: "Strict Esports team lineups.\r\nRoom codes will broadcast via WhatsApp channels." }
  ]);

  const [enrollments, setEnrollments] = useState<{[key: number]: number[]}>({
    101: [1, 2], // user_ids joined
    102: [1],
    103: [1, 2, 3]
  });

  const [matches, setMatches] = useState<MockMatch[]>([
    { id: 501, tournament_id: 103, round: 1, match_order: 1, player_1: users[0], player_2: users[1], room_id: 'ROOM-FF-981', room_password: 'booyah_pass_key', winner_id: null, score: '0-0', status: 'pending' },
    { id: 502, tournament_id: 103, round: 1, match_order: 2, player_1: users[2], player_2: null, room_id: 'ROOM-FF-982', room_password: 'auto_pass', winner_id: 3, score: 'BYE', status: 'completed', details: 'Advanced via BYE unseeded slot' }
  ]);

  const [withdrawals, setWithdrawals] = useState<MockWithdrawal[]>([
    { id: 801, user_id: 1, username: 'anthony_booyah', email: 'anthonycyril321432@gmail.com', amount: 15.00, payment_method: 'PayPal', payment_details: 'anthonycyril321432@gmail.com', status: 'pending', created_at: '2026-06-21 21:10' },
    { id: 802, user_id: 2, username: 'fire_squad', email: 'firesquad_elite@gmail.com', amount: 30.00, payment_method: 'Skrill', payment_details: 'firesquad_payment@skrill.com', status: 'completed', created_at: '2026-06-20 15:45' }
  ]);

  const [transactions, setTransactions] = useState<MockTransaction[]>([
    { id: 301, user_id: 1, amount: -15.00, tx_type: 'withdrawal', details: 'Pending withdrawal via PayPal', created_at: '2026-06-21 21:10' },
    { id: 302, user_id: 2, amount: -30.00, tx_type: 'withdrawal', details: 'Pending withdrawal via Skrill', created_at: '2026-06-20 15:45' },
    { id: 303, user_id: 2, amount: 0.00, tx_type: 'withdrawal_payout', details: 'Disbursement approved. Reference ID withdrawal: #802', created_at: '2026-06-20 16:30' },
    { id: 304, user_id: 1, amount: -10.00, tx_type: 'entry_fee', details: 'Joined Tournament ID: 101', created_at: '2026-06-21 22:15' },
    { id: 305, user_id: 2, amount: -10.00, tx_type: 'entry_fee', details: 'Joined Tournament ID: 101', created_at: '2026-06-21 22:20' }
  ]);

  // --- SIMULATION WORKSPACE ROUTING SYSTEM ---
  // Renders pages: 'index' | 'tournaments' | 'wallet' | 'leaderboard' | 'admin_dash' | 'admin_tournaments' | 'admin_withdrawals'
  const [simPage, setSimPage] = useState<'index' | 'tournaments' | 'wallet' | 'leaderboard' | 'admin_dash' | 'admin_tournaments' | 'admin_withdrawals'>('index');
  const [selectedTourneyId, setSelectedTourneyId] = useState<number | null>(null);
  
  // Form submission alerts
  const [simAlert, setSimAlert] = useState<{message: string, status: 'success' | 'error'} | null>(null);

  // Triggering alert fading
  useEffect(() => {
    if (simAlert) {
      const timer = setTimeout(() => setSimAlert(null), 5000);
      return () => clearTimeout(timer);
    }
  }, [simAlert]);

  // Handle Mock Persona Switching
  const selectPersona = (userId: number) => {
    const freshUser = users.find(u => u.id === userId);
    if (freshUser) {
      setActiveUser(freshUser);
      setSimAlert({
        message: `Switched perspective to: ${freshUser.username} (${freshUser.role.toUpperCase()})`,
        status: 'success'
      });
      // Route appropriately based on role permissions
      if (freshUser.role === 'admin') {
        setSimPage('admin_dash');
      } else {
        setSimPage('index');
      }
    }
  };

  // Trigger copy to clipboard
  const handleCopyCode = () => {
    navigator.clipboard.writeText(selectedSource.code);
    setCopiedCode(true);
    setTimeout(() => setCopiedCode(false), 2000);
  };

  const handleCopySchema = () => {
    navigator.clipboard.writeText(MySqlSchema);
    setCopiedSchema(true);
    setTimeout(() => setCopiedSchema(false), 2000);
  };

  const filteredFiles = selectedCategory === 'all' 
    ? sourceFiles 
    : sourceFiles.filter(f => f.category === selectedCategory);

  // --- SIMULATION LOGIC CONTROLE ---
  const handleEnrollMock = (tId: number, ffId: string) => {
    const tourney = tournaments.find(t => t.id === tId);
    if (!tourney) return;

    if (tourney.status !== 'open') {
      setSimAlert({ message: 'Registration has locked or closed for this tournament.', status: 'error' });
      return;
    }

    if (tourney.slots_taken >= tourney.max_slots) {
      setSimAlert({ message: 'Lobby is fully booked.', status: 'error' });
      return;
    }

    if (activeUser.balance < tourney.entry_fee) {
      setSimAlert({ message: 'Error: Insufficient funds in character wallet.', status: 'error' });
      return;
    }

    const currentEnrollments = enrollments[tId] || [];
    if (currentEnrollments.includes(activeUser.id)) {
      setSimAlert({ message: 'Duplication Error: You are registered already.', status: 'error' });
      return;
    }

    // Atomic simulations updates
    // 1. Deduct balance from user array
    setUsers(userList => userList.map(u => u.id === activeUser.id ? { ...u, balance: u.balance - tourney.entry_fee } : u));
    setActiveUser(u => ({ ...u, balance: u.balance - tourney.entry_fee }));

    // 2. Add enrollment id
    setEnrollments(prev => ({
      ...prev,
      [tId]: [...currentEnrollments, activeUser.id]
    }));

    // 3. Increment taken slots
    setTournaments(prevT => prevT.map(t => t.id === tId ? { ...t, slots_taken: t.slots_taken + 1 } : t));

    // 4. Log transactions
    const txId = Math.floor(Math.random() * 1000) + 400;
    setTransactions(prevTx => [
      {
        id: txId,
        user_id: activeUser.id,
        amount: -tourney.entry_fee,
        tx_type: 'entry_fee',
        details: `Joined Tournament ID: ${tourney.id} (Ref: ${ffId})`,
        created_at: new Date().toISOString().replace('T', ' ').substring(0, 19)
      },
      ...prevTx
    ]);

    setSimAlert({ message: `Successfully registered for ${tourney.title}! -$${tourney.entry_fee.toFixed(2)} deducted.`, status: 'success' });
  };

  const handleWithdrawalMock = (amount: number, method: string, details: string) => {
    if (amount < 5.0) {
      setSimAlert({ message: 'Error: Payout threshold minimum is $5.00.', status: 'error' });
      return;
    }
    if (activeUser.balance < amount) {
      setSimAlert({ message: 'Error: Insufficient funds for cash-out.', status: 'error' });
      return;
    }

    // Process simulation payout
    // 1. Mutate balance
    setUsers(userList => userList.map(u => u.id === activeUser.id ? { ...u, balance: u.balance - amount } : u));
    setActiveUser(u => ({ ...u, balance: u.balance - amount }));

    // 2. Log withdrawal queue
    const wdId = Math.floor(Math.random() * 1000) + 900;
    setWithdrawals(prevWd => [
      {
        id: wdId,
        user_id: activeUser.id,
        username: activeUser.username,
        email: activeUser.email,
        amount: amount,
        payment_method: method,
        payment_details: details,
        status: 'pending',
        created_at: new Date().toISOString().replace('T', ' ').substring(0, 19)
      },
      ...prevWd
    ]);

    // 3. Log statements ledger
    const txId = Math.floor(Math.random() * 1000) + 500;
    setTransactions(prevTx => [
      {
        id: txId,
        user_id: activeUser.id,
        amount: -amount,
        tx_type: 'withdrawal',
        details: `Pending withdrawal via ${method}`,
        created_at: new Date().toISOString().replace('T', ' ').substring(0, 19)
      },
      ...prevTx
    ]);

    setSimAlert({ message: `Withdrawal request for $${amount.toFixed(2)} submitted! Balance deducted.`, status: 'success' });
  };

  const handleCreateTournamentMock = (title: string, prize: number, fee: number, slots: number, rules: string) => {
    const lobbyId = Math.floor(Math.random() * 100) + 110;
    const newLobby: MockTournament = {
      id: lobbyId,
      title,
      prize_pool: prize,
      entry_fee: fee,
      max_slots: slots,
      slots_taken: 0,
      status: 'open',
      start_time: '2026-06-29 19:00',
      rules
    };

    setTournaments(prev => [...prev, newLobby]);
    setEnrollments(prev => ({ ...prev, [lobbyId]: [] }));
    setSimAlert({ message: `New Tournament "${title}" successfully launched across the public dashboard!`, status: 'success' });
  };

  const handleGenerateBracketsMock = (tId: number) => {
    const listJoinedUserIds = enrollments[tId] || [];
    if (listJoinedUserIds.length < 2) {
      setSimAlert({ message: 'Prerequisite Failure: Need at least 2 participants within the lobby.', status: 'error' });
      return;
    }

    const shuffledIds = [...listJoinedUserIds].sort(() => Math.random() - 0.5);
    const newMatches: MockMatch[] = [];

    // Pair up
    let matchCounter = 1;
    for (let i = 0; i < shuffledIds.length; i += 2) {
      const u1 = users.find(u => u.id === shuffledIds[i]) || null;
      const u2 = i + 1 < shuffledIds.length ? users.find(u => u.id === shuffledIds[i + 1]) || null : null;

      newMatches.push({
        id: Math.floor(Math.random() * 1000) + 600,
        tournament_id: tId,
        round: 1,
        match_order: matchCounter++,
        player_1: u1,
        player_2: u2,
        room_id: `ROOM-LOBBY-${Math.floor(Math.random() * 900) + 100}`,
        room_password: `key_${Math.random().toString(36).substring(3, 8)}`,
        winner_id: u2 === null ? shuffledIds[i] : null, // Bye auto winner
        score: u2 === null ? 'BYE' : '0-0',
        status: u2 === null ? 'completed' : 'pending',
        details: u2 === null ? 'Seeded bye advance' : undefined
      });
    }

    setMatches(prev => [...prev.filter(m => m.tournament_id !== tId), ...newMatches]);
    setTournaments(prevT => prevT.map(t => t.id === tId ? { ...t, status: 'active' } : t));
    setSimAlert({ message: `Secure Brackets successfully generated! ${newMatches.length} matches mapped.`, status: 'success' });
  };

  const handleUpdateRoomMock = (matchId: number, rId: string, rPass: string) => {
    setMatches(prev => prev.map(m => m.id === matchId ? { ...m, room_id: rId, room_password: rPass } : m));
    setSimAlert({ message: 'Room configuration updated. Contestants can view parameters.', status: 'success' });
  };

  const handleResolveMatchMock = (matchId: number, winnerId: number, score: string) => {
    const match = matches.find(m => m.id === matchId);
    if (!match) return;

    setMatches(prev => prev.map(m => m.id === matchId ? { ...m, winner_id: winnerId, score, status: 'completed' } : m));
    
    // Automatically credit winner balance if tournament is fully resolved!
    const tourney = tournaments.find(t => t.id === match.tournament_id);
    if (tourney) {
      setUsers(prevUsers => prevUsers.map(u => {
        if (u.id === winnerId) {
          const rewardAmount = tourney.prize_pool;
          
          // Log reward credit
          const txId = Math.floor(Math.random() * 1000) + 600;
          setTransactions(prevTx => [
            {
              id: txId,
              user_id: winnerId,
              amount: rewardAmount,
              tx_type: 'prize_payout',
              details: `Champion Prize: Won Tournament ID: ${tourney.id} with score ${score}`,
              created_at: new Date().toISOString().replace('T', ' ').substring(0, 19)
            },
            ...prevTx
          ]);

          return { ...u, balance: u.balance + rewardAmount };
        }
        return u;
      }));

      // Update source state if active user is winner
      if (activeUser.id === winnerId) {
        setActiveUser(u => ({ ...u, balance: u.balance + tourney.prize_pool }));
      }

      setTournaments(prevT => prevT.map(t => t.id === match.tournament_id ? { ...t, status: 'completed' } : t));
    }

    setSimAlert({ message: `Match #${matchId} resolved successfully. Tournament updated!`, status: 'success' });
  };

  const handleApproveWithdrawalMock = (wdId: number) => {
    const claim = withdrawals.find(w => w.id === wdId);
    if (!claim || claim.status === 'completed') return;

    setWithdrawals(prev => prev.map(w => w.id === wdId ? { ...w, status: 'completed' } : w));
    
    // Write completed statements log
    const txId = Math.floor(Math.random() * 1000) + 700;
    setTransactions(prevTx => [
      {
        id: txId,
        user_id: claim.user_id,
        amount: 0.00, // already deducted at submit; this represents payment dispatch
        tx_type: 'withdrawal_payout',
        details: `Disbursement approved. Reference ID withdrawal: #WD-${wdId}`,
        created_at: new Date().toISOString().replace('T', ' ').substring(0, 19)
      },
      ...prevTx
    ]);

    setSimAlert({ message: `Payout transaction Approved! Account funds routed to ${claim.payment_method}.`, status: 'success' });
  };

  const handleStaffBalanceAdjustmentMock = (userId: number, amt: number, desc: string) => {
    setUsers(userList => userList.map(u => u.id === userId ? { ...u, balance: u.balance + amt } : u));
    
    if (activeUser.id === userId) {
      setActiveUser(u => ({ ...u, balance: u.balance + amt }));
    }

    // Log transaction
    const txId = Math.floor(Math.random() * 1000) + 800;
    setTransactions(prevTx => [
      {
        id: txId,
        user_id: userId,
        amount: amt,
        tx_type: amt >= 0 ? 'deposit' : 'withdrawal',
        details: `Direct adjustment: ${desc}`,
        created_at: new Date().toISOString().replace('T', ' ').substring(0, 19)
      },
      ...prevTx
    ]);

    setSimAlert({ message: `Adjusted user balance by ${amt >= 0 ? '+' : ''}$${amt.toFixed(2)}. Statements logged.`, status: 'success' });
  };

  // HTML ids logic (requested in instructions)
  const appContainerId = "booyah-platform-container";

  return (
    <div id={appContainerId} className="bg-[#0b0c11] text-gray-200 font-sans min-h-screen flex flex-col selection:bg-orange-500 selection:text-white">
      
      {/* HEADER RAIL */}
      <header id="main-global-header" className="border-b border-orange-500/20 bg-[#121420]/95 backdrop-blur-md px-6 py-4 sticky top-0 z-40 flex flex-col md:flex-row justify-between items-center gap-4">
        <div className="flex items-center gap-3">
          <div className="h-10 w-10 rounded-xl bg-orange-600/15 border border-orange-500/30 flex items-center justify-center text-orange-500 shadow-lg shadow-orange-500/5">
            <Trophy className="h-5 w-5 animate-pulse" />
          </div>
          <div>
            <div className="flex items-center gap-2">
              <span className="font-extrabold italic text-orange-500 tracking-widest text-lg">BOOYAH BATTLE ARENA</span>
              <span className="text-[10px] uppercase font-mono tracking-wider font-extrabold bg-orange-500/15 border border-orange-500/30 text-orange-400 px-2 py-0.5 rounded-full">PHP SECURED</span>
            </div>
            <p className="text-xs text-gray-500 font-medium">Free Fire eSports Tournament Portal & Code Workspace Explorer</p>
          </div>
        </div>

        {/* Global tab Switchers */}
        <div className="flex bg-[#181a26] border border-gray-800 p-1 rounded-xl">
          <button 
            id="tab-sim-btn"
            onClick={() => setActiveTab('simulator')}
            className={`flex items-center gap-2 text-xs font-bold uppercase italic px-4 py-2.5 rounded-lg transition-all ${activeTab === 'simulator' ? 'bg-orange-500 text-white shadow-lg shadow-orange-500/25' : 'text-gray-400 hover:text-white'}`}
          >
            <Play className="h-3.5 w-3.5" /> Sandbox Emulator
          </button>
          <button 
            id="tab-exp-btn"
            onClick={() => setActiveTab('explorer')}
            className={`flex items-center gap-2 text-xs font-bold uppercase italic px-4 py-2.5 rounded-lg transition-all ${activeTab === 'explorer' ? 'bg-orange-500 text-white shadow-lg shadow-orange-500/25' : 'text-gray-400 hover:text-white'}`}
          >
            <Code className="h-3.5 w-3.5" /> PHP Source Code
          </button>
          <button 
            id="tab-db-btn"
            onClick={() => setActiveTab('db')}
            className={`flex items-center gap-2 text-xs font-bold uppercase italic px-4 py-2.5 rounded-lg transition-all ${activeTab === 'db' ? 'bg-orange-500 text-white shadow-lg shadow-orange-500/25' : 'text-gray-400 hover:text-white'}`}
          >
            <Database className="h-3.5 w-3.5" /> MySQL Database Schema
          </button>
        </div>
      </header>

      {/* PERSPECTIVE SWITCHBAR FOR EMULATION */}
      <div id="sim-persona-switchbar" className="bg-[#171926]/60 border-b border-gray-850 px-6 py-2.5 flex flex-wrap items-center justify-between gap-3 text-xs">
        <div className="flex items-center gap-2.5">
          <Sparkles className="h-4 w-4 text-orange-400 animate-spin" />
          <span className="font-semibold text-gray-400 uppercase tracking-wider text-[11px]">Toggle Sandbox Persona:</span>
          <div className="flex gap-2">
            {users.map(u => (
              <button
                id={`persona-btn-${u.id}`}
                key={u.id}
                onClick={() => selectPersona(u.id)}
                className={`px-3 py-1.5 rounded-lg border flex items-center gap-1.5 font-bold transition-all ${activeUser.id === u.id ? 'bg-orange-500/10 border-orange-500/40 text-orange-400' : 'bg-gray-850 border-gray-800 text-gray-400 hover:text-white'}`}
              >
                <User className="h-3 w-3" />
                {u.username} <span className="text-[9px] px-1 bg-gray-800 rounded font-normal text-gray-400">({u.role})</span>
              </button>
            ))}
          </div>
        </div>
        <div className="text-gray-500 flex items-center gap-1">
          <Terminal className="h-3.5 w-3.5" />
          <span>Active Context: <strong className="text-orange-500 font-mono">{activeUser.username}</strong></span>
        </div>
      </div>

      {/* DYNAMIC ALERT BANNER */}
      {simAlert && (
        <div id="sim-banner-notification" className={`mx-6 mt-4 p-4 rounded-xl border flex items-center gap-3 text-sm animate-bounce ${simAlert.status === 'success' ? 'bg-emerald-500/15 border-emerald-500/30 text-emerald-400' : 'bg-red-500/15 border-red-500/30 text-red-400'}`}>
          <ShieldCheck className="h-5 w-5 flex-shrink-0" />
          <span><strong className="uppercase">{simAlert.status}</strong>: {simAlert.message}</span>
        </div>
      )}

      {/* MAIN CONTAINER */}
      <main id="app-workspace-body" className="flex-grow flex flex-col">
        
        {/* ========================================================== */}
        {/* 1. PLAY SANDBOX EMULATOR                                   */}
        {/* ========================================================== */}
        {activeTab === 'simulator' && (
          <div className="p-6 flex flex-col xl:flex-row gap-6">
            
            {/* Left Column: Emulator Navigation Controls */}
            <div className="xl:w-64 flex-shrink-0 space-y-4">
              <div className="bg-[#121420] border border-gray-800 rounded-xl p-4">
                <h4 className="text-xs font-bold text-gray-500 uppercase tracking-widest pl-1 mb-3">Simulated Router</h4>
                <div className="flex flex-col gap-1">
                  
                  {/* Public views */}
                  <span className="text-[10px] text-orange-500/70 font-black uppercase tracking-wider pl-2 mt-2 mb-1 border-l border-orange-500/20">Public Portals (Client)</span>
                  <button 
                     onClick={() => setSimPage('index')}
                     className={`flex items-center justify-between text-left text-xs font-semibold px-3 py-2 rounded-lg transition-all ${simPage === 'index' ? 'bg-orange-500/10 text-orange-400 border border-orange-500/20' : 'text-gray-400 hover:bg-gray-850 hover:text-white'}`}
                  >
                    <span>index.php</span>
                    <span className="text-[9px] text-gray-600 font-mono">Home</span>
                  </button>
                  <button 
                     onClick={() => { setSimPage('tournaments'); setSelectedTourneyId(null); }}
                     className={`flex items-center justify-between text-left text-xs font-semibold px-3 py-2 rounded-lg transition-all ${(simPage === 'tournaments' && selectedTourneyId === null) ? 'bg-orange-500/10 text-orange-400 border border-orange-500/20' : 'text-gray-400 hover:bg-gray-850 hover:text-white'}`}
                  >
                    <span>tournaments.php</span>
                    <span className="text-[9px] text-gray-600 font-mono">Lobbies</span>
                  </button>
                  <button 
                     onClick={() => setSimPage('wallet')}
                     className={`flex items-center justify-between text-left text-xs font-semibold px-3 py-2 rounded-lg transition-all ${simPage === 'wallet' ? 'bg-orange-500/10 text-orange-400 border border-orange-500/20' : 'text-gray-400 hover:bg-gray-850 hover:text-white'}`}
                  >
                    <span>wallet.php</span>
                    <span className="text-[9px] text-gray-600 font-mono">My Wallet</span>
                  </button>
                  <button 
                     onClick={() => setSimPage('leaderboard')}
                     className={`flex items-center justify-between text-left text-xs font-semibold px-3 py-2 rounded-lg transition-all ${simPage === 'leaderboard' ? 'bg-orange-500/10 text-orange-400 border border-orange-500/20' : 'text-gray-400 hover:bg-gray-850 hover:text-white'}`}
                  >
                    <span>leaderboard.php</span>
                    <span className="text-[9px] text-gray-600 font-mono">Champs</span>
                  </button>

                  {/* Administrative views */}
                  <span className="text-[10px] text-red-500/70 font-black uppercase tracking-wider pl-2 mt-4 mb-1 border-l border-red-500/20">Admin Portals (Secured)</span>
                  <button 
                     onClick={() => setSimPage('admin_dash')}
                     className={`flex items-center justify-between text-left text-xs font-semibold px-3 py-2 rounded-lg transition-all ${simPage === 'admin_dash' ? 'bg-red-500/10 text-red-400 border border-red-500/20' : 'text-gray-400 hover:bg-gray-850 hover:text-white'}`}
                  >
                    <span>admin/dashboard.php</span>
                    <span className="text-[9px] text-gray-600 font-mono">Admin HQ</span>
                  </button>
                  <button 
                     onClick={() => setSimPage('admin_tournaments')}
                     className={`flex items-center justify-between text-left text-xs font-semibold px-3 py-2 rounded-lg transition-all ${simPage === 'admin_tournaments' ? 'bg-red-500/10 text-red-400 border border-red-500/20' : 'text-gray-400 hover:bg-gray-850 hover:text-white'}`}
                  >
                    <span>admin/tournaments.php</span>
                    <span className="text-[9px] text-gray-600 font-mono">Brackets</span>
                  </button>
                  <button 
                     onClick={() => setSimPage('admin_withdrawals')}
                     className={`flex items-center justify-between text-left text-xs font-semibold px-3 py-2 rounded-lg transition-all ${simPage === 'admin_withdrawals' ? 'bg-red-500/10 text-red-400 border border-red-500/20' : 'text-gray-400 hover:bg-gray-850 hover:text-white'}`}
                  >
                    <span>admin/withdrawals.php</span>
                    <span className="text-[9px] text-gray-600 font-mono">Payouts</span>
                  </button>
                </div>
              </div>

              {/* Security checkpoint banner */}
              <div className="bg-orange-500/5 border border-orange-500/10 rounded-xl p-4 text-xs">
                <div className="flex items-center gap-2 text-orange-400 font-bold mb-1.5 uppercase tracking-wide">
                  <ShieldCheck className="h-4 w-4" />
                  <span>PREMIUM SECURITY CORE</span>
                </div>
                <p className="text-gray-500 leading-relaxed">The physical PHP scripts inside the repository folder match this simulation logic exactly, defending against injection attacks.</p>
              </div>
            </div>

            {/* Right Column: Simulated Output Screen inside a Device Context Container */}
            <div className="flex-grow">
              <div className="bg-[#121420] border border-gray-850 rounded-2xl overflow-hidden shadow-2xl relative min-h-[550px] flex flex-col justify-between">
                
                {/* Simulator Device Header */}
                <div className="bg-[#161829] px-6 py-3.5 border-b border-gray-850 flex items-center justify-between">
                  <div className="flex items-center gap-2">
                    <span className="h-3 w-3 rounded-full bg-red-500"></span>
                    <span className="h-3 w-3 rounded-full bg-yellow-500"></span>
                    <span className="h-3 w-3 rounded-full bg-green-500"></span>
                    <span className="text-xs text-gray-500 font-mono bg-[#0b0c11] px-3 py-1 rounded-lg border border-gray-800/80 ml-2">
                      https://booyaharena.com/{simPage}.php{selectedTourneyId ? `?id=${selectedTourneyId}` : ''}
                    </span>
                  </div>
                  <div className="text-[10px] text-gray-500 uppercase tracking-wider font-extrabold flex items-center gap-1.5">
                    <span className="inline-block w-2 h-2 rounded-full bg-emerald-500 animate-ping"></span>
                    <span>SIMULATED ENVIRONMENT</span>
                  </div>
                </div>

                {/* Simulated Content Area */}
                <div className="p-6 flex-grow">
                  
                  {/* ========================================================== */}
                  {/* SIMULATOR: HOME PAGE (index.php)                           */}
                  {/* ========================================================== */}
                  {simPage === 'index' && (
                    <div className="space-y-6">
                      <div className="bg-cover bg-center rounded-2xl p-8 relative overflow-hidden border border-orange-500/10" style={{ backgroundImage: "linear-gradient(rgba(0,0,0,0.85), rgba(0,0,0,0.85)), url('https://images.unsplash.com/photo-1542751371-adc38448a05e?q=80&w=600')" }}>
                        <span className="bg-orange-500/20 border border-orange-500/30 text-orange-400 text-[10px] font-bold px-3 py-1 rounded-full uppercase tracking-widest inline-block mb-3">CONQUER THE BATTLEGROUNDS</span>
                        <h1 className="text-3xl md:text-5xl font-extrabold italic uppercase leading-none tracking-tight">Claim Your <span className="text-transparent bg-clip-text bg-gradient-to-r from-orange-400 to-red-500">BOOYAH!</span></h1>
                        <p className="text-gray-400 text-sm max-w-xl mt-2 leading-relaxed">Secure Free Fire tournament matching with automated tournament bracket algorithms and dual-locked wallet transactions payouts.</p>
                      </div>

                      <div className="flex justify-between items-end border-b border-gray-800 pb-2">
                        <div>
                          <h2 className="text-lg font-black italic uppercase text-orange-400">Featured Active Tournaments</h2>
                          <p className="text-xs text-gray-500">Join direct matches via available brackets.</p>
                        </div>
                        <button onClick={() => setSimPage('tournaments')} className="text-xs text-orange-500 hover:underline">See all <ChevronRight className="h-3 w-3 inline" /></button>
                      </div>

                      <div className="grid grid-cols-1 md:grid-cols-2 gap-4">
                        {tournaments.map(t => (
                          <div key={t.id} className="bg-[#181a26]/90 border border-gray-800 rounded-xl p-5 hover:border-orange-500/20 transition-all flex flex-col justify-between">
                            <div>
                              <div className="flex justify-between items-center mb-2">
                                <span className={`text-[9px] font-bold px-2 py-0.5 rounded-full uppercase ${t.status === 'open' ? 'bg-emerald-500/10 text-emerald-400 border border-emerald-500/20' : 'bg-orange-500/10 text-orange-400 border border-orange-500/20'}`}>{t.status}</span>
                                <span className="text-[10px] text-gray-500">{t.start_time}</span>
                              </div>
                              <h3 className="font-bold text-white uppercase italic text-sm">{t.title}</h3>
                              <div className="grid grid-cols-3 gap-2 text-xs border-t border-gray-850 mt-3 pt-3">
                                <div>
                                  <span className="text-gray-500 block text-[9px] uppercase">Reward</span>
                                  <strong className="text-orange-400">${t.prize_pool}</strong>
                                </div>
                                <div>
                                  <span className="text-gray-500 block text-[9px] uppercase">Buy-In</span>
                                  <strong className="text-gray-300">{t.entry_fee > 0 ? `$${t.entry_fee}` : 'Free'}</strong>
                                </div>
                                <div>
                                  <span className="text-gray-500 block text-[9px] uppercase">Slots</span>
                                  <strong className="text-gray-300">{t.slots_taken} / {t.max_slots}</strong>
                                </div>
                              </div>
                            </div>
                            <button 
                              onClick={() => { setSelectedTourneyId(t.id); setSimPage('tournaments'); }}
                              className="mt-4 bg-orange-500 hover:bg-orange-600 text-white text-xs font-bold py-2 rounded-lg uppercase italic tracking-wide transition-all"
                            >
                              Register Lobby Checkpoint
                            </button>
                          </div>
                        ))}
                      </div>
                    </div>
                  )}

                  {/* ========================================================== */}
                  {/* SIMULATOR: LOBBIES CHECKPOINT (tournaments.php)            */}
                  {/* ========================================================== */}
                  {simPage === 'tournaments' && (
                    <div>
                      {selectedTourneyId === null ? (
                        <div className="space-y-4">
                          <h2 className="text-xl font-extrabold italic uppercase tracking-wider text-orange-500 border-b border-gray-850 pb-2">Active Esports Lobbies</h2>
                          <div className="grid grid-cols-1 md:grid-cols-2 gap-4">
                            {tournaments.map(t => (
                              <div key={t.id} className="bg-[#181a26]/90 border border-gray-800 rounded-xl p-5 flex flex-col justify-between">
                                <div>
                                  <h3 className="font-bold text-white uppercase italic text-sm mb-1">{t.title}</h3>
                                  <p className="text-xs text-gray-500">{t.start_time}</p>
                                  <div className="flex justify-between text-xs text-gray-400 mt-4 border-t border-b border-gray-800 py-2">
                                    <span>Reward Pool: <strong className="text-orange-500">${t.prize_pool}</strong></span>
                                    <span>Buy-In: <strong className="text-white">${t.entry_fee}</strong></span>
                                  </div>
                                </div>
                                <button 
                                  onClick={() => setSelectedTourneyId(t.id)} 
                                  className="mt-4 bg-orange-500 hover:bg-orange-600 text-white text-xs font-bold py-2 rounded-lg uppercase"
                                >
                                  Open checkpoint details
                                </button>
                              </div>
                            ))}
                          </div>
                        </div>
                      ) : (
                        (() => {
                          const tourney = tournaments.find(t => t.id === selectedTourneyId);
                          if (!tourney) return <p>Lobby not found</p>;
                          
                          const listUsersInTourney = enrollments[selectedTourneyId] || [];
                          const userHasJoined = listUsersInTourney.includes(activeUser.id);
                          const lobbyMatchesList = matches.filter(m => m.tournament_id === selectedTourneyId);

                          return (
                            <div className="space-y-6">
                              <button onClick={() => setSelectedTourneyId(null)} className="text-xs text-gray-500 hover:text-white flex items-center gap-1">
                                &larr; Return to Lobbies
                              </button>

                              <div className="bg-[#171926] border border-gray-800 rounded-xl p-6">
                                <div className="flex justify-between items-start gap-4 flex-wrap border-b border-gray-850 pb-4 mb-4">
                                  <div>
                                    <span className="bg-orange-500/10 border border-orange-500/30 text-orange-400 text-[10px] uppercase font-mono font-bold px-3 py-1 rounded inline-block mb-2">LOBBY OPEN</span>
                                    <h2 className="text-xl font-extrabold italic uppercase text-orange-400">{tourney.title}</h2>
                                    <p className="text-xs text-gray-500 mt-1">Schedules: {tourney.start_time}</p>
                                  </div>
                                  <div className="text-right">
                                    <span className="text-[10px] text-gray-500 block">PRIZE REWARD POOL</span>
                                    <strong className="text-emerald-400 text-2xl font-black italic">${tourney.prize_pool}</strong>
                                  </div>
                                </div>

                                <div className="grid grid-cols-3 gap-2 text-xs mb-4">
                                  <div className="bg-[#11121d] p-3 rounded-lg border border-gray-850">
                                    <span className="text-gray-500 block text-[10px] uppercase">Entry Fee</span>
                                    <strong className="text-white">${tourney.entry_fee.toFixed(2)}</strong>
                                  </div>
                                  <div className="bg-[#11121d] p-3 rounded-lg border border-gray-850">
                                    <span className="text-gray-500 block text-[10px] uppercase">Slots Left</span>
                                    <strong className="text-white">{tourney.slots_taken} / {tourney.max_slots} Filled</strong>
                                  </div>
                                  <div className="bg-[#11121d] p-3 rounded-lg border border-gray-850">
                                    <span className="text-gray-500 block text-[10px] uppercase">Regulations</span>
                                    <strong className="text-white">Clash Squad 1v1</strong>
                                  </div>
                                </div>

                                <div className="bg-[#11121d] p-4 rounded-lg text-xs leading-relaxed text-gray-400 border border-gray-850 mb-6">
                                  <span className="text-orange-400 font-bold block uppercase tracking-wide mb-1">Standard Regulations:</span>
                                  {tourney.rules}
                                </div>

                                {/* Join Checklist */}
                                {tourney.status === 'open' ? (
                                  userHasJoined ? (
                                    <div className="bg-emerald-500/10 border border-emerald-500/20 text-emerald-400 p-3.5 rounded-lg text-xs text-center font-bold">
                                      ✓ You are securely registered! Balance was successfully checked and deducted.
                                    </div>
                                  ) : (
                                    <div className="bg-[#11121d] border border-orange-500/20 rounded-xl p-4 max-w-sm">
                                      <h4 className="text-xs font-bold text-orange-400 uppercase tracking-wide mb-2">Check-in registration</h4>
                                      <div className="space-y-3">
                                        <div>
                                          <label className="block text-[10px] text-gray-500 font-bold mb-1">CHARACTERS LOGGED FREE FIRE ID</label>
                                          <div className="relative">
                                            <Crosshair className="absolute left-2.5 top-1/2 -translate-y-1/2 text-gray-500 h-3 w-3" />
                                            <input type="text" className="w-full bg-[#1c1e2f] border border-gray-800 rounded p-1.5 pl-8 text-xs text-white focus:outline-none" defaultValue={activeUser.freefire_id} />
                                          </div>
                                        </div>
                                        <button 
                                          onClick={() => handleEnrollMock(selectedTourneyId, activeUser.freefire_id)}
                                          className="w-full bg-orange-500 hover:bg-orange-600 text-white text-xs font-bold py-2 rounded-lg uppercase italic tracking-wide"
                                        >
                                          Pay Entry Fee & Confirm Signup
                                        </button>
                                      </div>
                                    </div>
                                  )
                                ) : (
                                  <div className="p-3 bg-orange-500/5 text-orange-400 border border-orange-500/15 text-xs text-center rounded-lg">
                                    Lobby registration is closed. Status mode is currently: <strong className="uppercase">{tourney.status}</strong>.
                                  </div>
                                )}
                              </div>

                              {/* Simulated Brackets output inside tournaments.php */}
                              <div className="bg-[#171926] border border-gray-800 rounded-xl p-5">
                                <h3 className="text-sm font-bold text-orange-400 uppercase tracking-widest mb-4">LOBBY MATCH SCHEDULING TREE (Brackets)</h3>
                                {lobbyMatchesList.length === 0 ? (
                                  <div className="text-center py-8 text-xs text-gray-600 bg-[#11121d] rounded-lg border border-gray-850">
                                    No brackets generated. Admin must trigger bracket seed.
                                  </div>
                                ) : (
                                  <div className="grid grid-cols-1 sm:grid-cols-2 gap-4">
                                    {lobbyMatchesList.map(m => (
                                      <div key={m.id} className="bg-[#11121d] border border-gray-850 p-4 rounded-xl flex flex-col justify-between">
                                        <div className="flex justify-between items-center text-[10px] text-gray-550 border-b border-gray-800 pb-2 mb-2">
                                          <span>Match #{m.id} (Round {m.round})</span>
                                          <span className={`font-bold ${m.status === 'completed' ? 'text-gray-500' : 'text-orange-500'}`}>{m.status.toUpperCase()}</span>
                                        </div>
                                        
                                        <div className="space-y-2">
                                          <div className="flex justify-between bg-[#171926] p-2 rounded text-xs items-center">
                                            <span className="truncate">{m.player_1?.username || 'unseeded player'}</span>
                                            {m.winner_id === m.player_1?.id && <span className="text-[9px] bg-emerald-500/20 text-emerald-400 border border-emerald-500/10 px-1 py-0.5 rounded uppercase">BOOYAH!</span>}
                                          </div>
                                          <div className="flex justify-between bg-[#171926] p-2 rounded text-xs items-center">
                                            <span className="truncate">{m.player_2?.username || 'unseeded player'}</span>
                                            {m.winner_id === m.player_2?.id && <span className="text-[9px] bg-emerald-500/20 text-emerald-400 border border-emerald-500/10 px-1 py-0.5 rounded uppercase font-bold">BOOYAH!</span>}
                                          </div>
                                        </div>

                                        {(m.room_id && m.status === 'pending' && (activeUser.id === m.player_1?.id || activeUser.id === m.player_2?.id)) && (
                                          <div className="mt-3 p-2 bg-orange-500/10 border border-orange-500/20 rounded text-[10px]">
                                            <span className="font-bold text-orange-400 block mb-0.5">SECURE COMBAT ROOM ACCESS:</span>
                                            <p className="text-gray-300">Room ID: <strong className="font-mono text-white">{m.room_id}</strong></p>
                                            <p className="text-gray-300">Password: <strong className="font-mono text-white">{m.room_password}</strong></p>
                                          </div>
                                        )}
                                      </div>
                                    ))}
                                  </div>
                                )}
                              </div>
                            </div>
                          );
                        })()
                      )}
                    </div>
                  )}

                  {/* ========================================================== */}
                  {/* SIMULATOR: MY WALLET (wallet.php)                          */}
                  {/* ========================================================== */}
                  {simPage === 'wallet' && (
                    <div className="space-y-6">
                      <div className="grid grid-cols-1 md:grid-cols-3 gap-6">
                        
                        {/* Balance counter card */}
                        <div className="bg-gradient-to-r from-orange-600 to-red-650 rounded-2xl p-6 border border-orange-500/20 flex flex-col justify-between shadow-lg relative overflow-hidden">
                          <div className="absolute right-2 bottom-2 text-7xl font-extrabold italic text-white/5 font-mono">B</div>
                          <div>
                            <span className="text-xs text-white/70 block uppercase font-bold tracking-wider">Account Winnings Balance</span>
                            <h2 className="text-4xl font-extrabold italic text-white mt-1">${activeUser.balance.toFixed(2)}</h2>
                          </div>
                          <span className="text-[10px] text-white/80 block mt-4">Character Tag: <strong className="text-white font-mono">{activeUser.freefire_id}</strong></span>
                        </div>

                        {/* Withdraw request container */}
                        <div className="md:col-span-2 bg-[#171926] border border-gray-850 rounded-xl p-5">
                          <h3 className="text-xs font-bold text-orange-500 uppercase tracking-widest mb-3 flex items-center gap-1.5"><DollarSign className="h-4 w-4" /> Withdraw winnings securely</h3>
                          
                          <form onSubmit={(e) => {
                            e.preventDefault();
                            const form = e.target as HTMLFormElement;
                            const amount = parseFloat((form.elements.namedItem('amount') as HTMLInputElement).value);
                            const method = (form.elements.namedItem('method') as HTMLSelectElement).value;
                            const details = (form.elements.namedItem('details') as HTMLTextAreaElement).value;
                            handleWithdrawalMock(amount, method, details);
                            form.reset();
                          }} className="space-y-3 text-xs">
                            <div className="grid grid-cols-2 gap-3">
                              <div>
                                <label className="block text-[10px] text-gray-500 font-bold mb-1">PAYOUT AMOUNT ($)</label>
                                <input type="number" step="0.01" min="5.00" name="amount" required className="w-full bg-[#11121d] border border-gray-800 rounded p-2 focus:border-orange-500 focus:outline-none" placeholder="Minimum $5.00" />
                              </div>
                              <div>
                                <label className="block text-[10px] text-gray-500 font-bold mb-1">PAYOUT METHOD</label>
                                <select name="method" required className="w-full bg-[#11121d] border border-gray-800 rounded p-2 focus:border-orange-500 focus:outline-none">
                                  <option value="PayPal">PayPal Balance Transfer</option>
                                  <option value="Skrill">Skrill e-Wallet</option>
                                  <option value="LocalBank">Local Bank Transfer</option>
                                </select>
                              </div>
                            </div>
                            <div>
                              <label className="block text-[10px] text-gray-500 font-bold mb-1">ACCOUNT COORDINATES / RECEIPT DETAILS</label>
                              <textarea rows={2} name="details" required className="w-full bg-[#11121d] border border-gray-800 rounded p-2 focus:outline-none focus:border-orange-500" placeholder="e.g. Account email or banking details..."></textarea>
                            </div>
                            <button type="submit" className="bg-orange-500 hover:bg-orange-600 text-white font-bold text-xs py-2 px-4 rounded-lg uppercase tracking-wide">Submit Payout Request</button>
                          </form>
                        </div>
                      </div>

                      {/* Statements history */}
                      <div className="bg-[#171926] border border-gray-800 rounded-xl p-5">
                        <h3 className="text-sm font-bold text-orange-400 uppercase tracking-widest pl-1 mb-4 flex items-center gap-1.5"><Wallet className="h-4 w-4 text-orange-500" /> Secure Financial history logs</h3>
                        <div className="space-y-2 max-h-48 overflow-y-auto pr-2">
                          {transactions.filter(tx => tx.user_id === activeUser.id).map(tx => (
                            <div key={tx.id} className="bg-[#11121d] border border-gray-850 p-3 rounded-lg flex items-center justify-between text-xs hover:border-gray-800 transition-colors">
                              <div className="flex items-center gap-3">
                                {tx.amount >= 0 ? (
                                  <div className="p-1.5 rounded bg-emerald-500/10 text-emerald-400 border border-emerald-500/10"><ArrowUpRight className="h-4 w-4" /></div>
                                ) : (
                                  <div className="p-1.5 rounded bg-red-500/10 text-red-500 border border-red-500/10"><ArrowDownLeft className="h-4 w-4" /></div>
                                )}
                                <div>
                                  <p className="font-bold">{tx.details}</p>
                                  <span className="text-[10px] text-gray-600">{tx.created_at}</span>
                                </div>
                              </div>
                              <span className={`font-mono font-bold ${tx.amount >= 0 ? 'text-emerald-400' : 'text-red-400'}`}>
                                {tx.amount >= 0 ? '+' : ''}${tx.amount.toFixed(2)}
                              </span>
                            </div>
                          ))}
                        </div>
                      </div>
                    </div>
                  )}

                  {/* ========================================================== */}
                  {/* SIMULATOR: CHAMPIONS LEADERBOARD (leaderboard.php)        */}
                  {/* ========================================================== */}
                  {simPage === 'leaderboard' && (
                    <div className="space-y-4">
                      <div className="text-center py-4 bg-[#171926] border-b border-gray-800 rounded-2xl">
                        <Trophy className="h-8 w-8 text-yellow-500 mx-auto animate-bounce mb-2" />
                        <h2 className="text-lg font-black italic uppercase text-orange-400">CHAMPIONS LEADERBOARD</h2>
                        <p className="text-xs text-gray-500">Global rankings sorted by accumulative eSports prize wallets.</p>
                      </div>

                      <div className="bg-[#181a26] border border-gray-800 rounded-xl overflow-hidden">
                        <table className="w-full text-left text-xs">
                          <thead className="bg-[#11121d] text-gray-500 font-bold uppercase border-b border-gray-850">
                            <tr>
                              <th className="py-3 px-4 text-center">Rank</th>
                              <th className="py-3 px-4">Player</th>
                              <th className="py-3 px-4">Free Fire ID</th>
                              <th className="py-3 px-4 text-right">Account Balance</th>
                            </tr>
                          </thead>
                          <tbody className="divide-y divide-gray-850">
                            {users.sort((a,b) => b.balance - a.balance).map((u, i) => (
                              <tr key={u.id} className="hover:bg-orange-500/5">
                                <td className="py-3 px-4 text-center font-bold">
                                  {i === 0 ? <span className="bg-yellow-500/10 text-yellow-400 border border-yellow-500/20 px-2 py-0.5 rounded">1st</span> : 
                                   i === 1 ? <span className="bg-slate-400/10 text-slate-300 border border-slate-400/20 px-2 py-0.5 rounded">2nd</span> :
                                   i === 2 ? <span className="bg-amber-700/25 text-amber-600 border border-amber-600/15 px-2 py-0.5 rounded">3rd</span> :
                                   <span>#{i+1}</span>}
                                </td>
                                <td className="py-3 px-4 font-bold text-gray-200">{u.username}</td>
                                <td className="py-3 px-4 font-mono text-gray-500">{u.freefire_id}</td>
                                <td className="py-3 px-4 text-right font-bold text-emerald-400">${u.balance.toFixed(2)}</td>
                              </tr>
                            ))}
                          </tbody>
                        </table>
                      </div>
                    </div>
                  )}

                  {/* ========================================================== */}
                  {/* SIMULATOR: ADMIN HQ (admin/dashboard.php)                  */}
                  {/* ========================================================== */}
                  {simPage === 'admin_dash' && (
                    <div className="space-y-6">
                      
                      {/* Access Guard Simulation */}
                      {activeUser.role !== 'admin' ? (
                        <div id="admin-escalation-blocker" className="bg-red-500/10 border border-red-500/30 p-8 text-center rounded-2xl max-w-md mx-auto">
                          <ShieldAlert className="h-12 w-12 text-red-500 mx-auto animate-bounce mb-3" />
                          <h3 className="text-lg font-black uppercase text-red-500">Access Denied: HTTP 403</h3>
                          <p className="text-gray-400 text-xs mt-2 leading-relaxed">Security policy restricts horizontal escalation! To access admin dashboards, select the <strong>'arena_grandmaster' admin persona</strong> on the toggle bar above.</p>
                        </div>
                      ) : (
                        <div className="space-y-6">
                          <div className="mb-4">
                            <span className="text-[10px] bg-red-500/10 border border-red-500/30 text-red-400 font-bold px-3 py-1 rounded-full"><Lock className="h-3 w-3 inline mr-1" /> SECURED CONTROL STATION</span>
                            <h2 className="text-xl font-bold tracking-wide uppercase italic mt-2 text-orange-500">Grandmaster Admin HQ</h2>
                          </div>

                          <div className="grid grid-cols-2 md:grid-cols-4 gap-4">
                            <div className="bg-[#181a26] border border-gray-800 p-4 rounded-xl text-center">
                              <span className="text-[10px] text-gray-500 uppercase block">Registered Users</span>
                              <strong className="text-2xl text-white font-extrabold">{users.length}</strong>
                            </div>
                            <div className="bg-[#181a26] border border-gray-800 p-4 rounded-xl text-center">
                              <span className="text-[10px] text-gray-500 uppercase block">Lobbies Seeding</span>
                              <strong className="text-2xl text-orange-500 font-extrabold">{tournaments.length}</strong>
                            </div>
                            <div className="bg-[#181a26] border border-gray-800 p-4 rounded-xl text-center">
                              <span className="text-[10px] text-gray-500 uppercase block">Pending claims</span>
                              <strong className="text-2xl text-red-400 font-extrabold">{withdrawals.filter(w => w.status === 'pending').length}</strong>
                            </div>
                            <div className="bg-[#181a26] border border-gray-800 p-4 rounded-xl text-center">
                              <span className="text-[10px] text-gray-500 uppercase block">Payouts Settled</span>
                              <strong className="text-2xl text-emerald-400 font-extrabold">{withdrawals.filter(w => w.status === 'completed').length}</strong>
                            </div>
                          </div>

                          <div className="grid grid-cols-1 md:grid-cols-3 gap-4">
                            <button onClick={() => setSimPage('admin_tournaments')} className="bg-[#181a26] hover:bg-orange-500/10 border border-orange-500/10 p-5 rounded-xl text-left transition-colors">
                              <Trophy className="h-6 w-6 text-orange-500 mb-2" />
                              <h4 className="font-bold text-white uppercase italic text-sm">Tournaments Control</h4>
                              <p className="text-[10px] text-gray-500 leading-relaxed mt-1">Configure match room entries and generate bracket node schedules dynamically.</p>
                            </button>
                            <button onClick={() => setSimPage('admin_withdrawals')} className="bg-[#181a26] hover:bg-orange-500/10 border border-orange-500/10 p-5 rounded-xl text-left transition-colors">
                              <Wallet className="h-6 w-6 text-orange-500 mb-2" />
                              <h4 className="font-bold text-white uppercase italic text-sm">Disbursement Queues</h4>
                              <p className="text-[10px] text-gray-500 leading-relaxed mt-1">Audit receiving banking details and authorize payouts claims safely.</p>
                            </button>
                            <button onClick={() => setSimPage('index')} className="bg-[#181a26] hover:bg-orange-500/10 border border-orange-500/10 p-5 rounded-xl text-left transition-colors">
                              <User className="h-6 w-6 text-orange-500 mb-2" />
                              <h4 className="font-bold text-white uppercase italic text-sm">Direct Game Previews</h4>
                              <p className="text-[10px] text-gray-500 leading-relaxed mt-1">Switch contexts back to players indices and monitor client frontends.</p>
                            </button>
                          </div>
                        </div>
                      )}
                    </div>
                  )}

                  {/* ========================================================== */}
                  {/* SIMULATOR: ADMIN BRACKETS (admin/tournaments.php)         */}
                  {/* ========================================================== */}
                  {simPage === 'admin_tournaments' && (
                    <div className="space-y-6">
                      {activeUser.role !== 'admin' ? (
                        <div className="bg-red-500/10 border border-red-500/30 p-8 text-center rounded-2xl max-w-md mx-auto">
                          <ShieldAlert className="h-12 w-12 text-red-500 mx-auto animate-bounce mb-3" />
                          <h3 className="text-lg font-black uppercase text-red-500">Access Denied: HTTP 403</h3>
                        </div>
                      ) : (
                        <div className="grid grid-cols-1 lg:grid-cols-3 gap-6">
                          
                          {/* Launch Tournament Sidebar */}
                          <div className="bg-[#181a26] border border-gray-800 rounded-xl p-5">
                            <h3 className="text-xs font-bold text-orange-500 uppercase tracking-widest mb-4 border-b border-gray-850 pb-2">Launch Tournament</h3>
                            
                            <form onSubmit={(e) => {
                              e.preventDefault();
                              const form = e.target as HTMLFormElement;
                              const title = (form.elements.namedItem('title') as HTMLInputElement).value;
                              const prize = parseFloat((form.elements.namedItem('prize') as HTMLInputElement).value);
                              const fee = parseFloat((form.elements.namedItem('fee') as HTMLInputElement).value);
                              const slots = parseInt((form.elements.namedItem('slots') as HTMLInputElement).value);
                              const rules = (form.elements.namedItem('rules') as HTMLTextAreaElement).value;
                              
                              handleCreateTournamentMock(title, prize, fee, slots, rules);
                              form.reset();
                            }} className="space-y-3 text-xs">
                              <div>
                                <label className="block text-[10px] text-gray-500 mb-1">TITLE</label>
                                <input type="text" name="title" required className="w-full bg-[#11121d] border border-gray-800 rounded p-1.5 focus:border-orange-500 focus:outline-none" placeholder="e.g. Clash Master S2" />
                              </div>

                              <div className="grid grid-cols-2 gap-2">
                                <div>
                                  <label className="block text-[10px] text-gray-500 mb-1">PRIZE POOL ($)</label>
                                  <input type="number" step="0.01" name="prize" required className="w-full bg-[#11121d] border border-gray-800 rounded p-1.5 focus:border-orange-500 focus:outline-none" placeholder="100.00" />
                                </div>
                                <div>
                                  <label className="block text-[10px] text-gray-500 mb-1">ENTRY FEE ($)</label>
                                  <input type="number" step="0.01" name="fee" required className="w-full bg-[#11121d] border border-gray-800 rounded p-1.5 focus:border-orange-500 focus:outline-none" placeholder="0.00" />
                                </div>
                              </div>

                              <div className="grid grid-cols-2 gap-2">
                                <div>
                                  <label className="block text-[10px] text-gray-500 mb-1">MAX SLOTS</label>
                                  <input type="number" name="slots" required className="w-full bg-[#11121d] border border-gray-800 rounded p-1.5 focus:border-orange-500 focus:outline-none" defaultValue="4" />
                                </div>
                              </div>

                              <div>
                                <label className="block text-[10px] text-gray-500 mb-1">RULES</label>
                                <textarea rows={2} name="rules" className="w-full bg-[#11121d] border border-gray-800 rounded p-1.5 focus:border-orange-500 focus:outline-none"></textarea>
                              </div>

                              <button type="submit" className="w-full bg-orange-500 hover:bg-orange-600 text-white font-bold py-2 rounded uppercase italic">LAUNCH LOBBY</button>
                            </form>
                          </div>

                          {/* Brackets generation control panels */}
                          <div className="lg:col-span-2 bg-[#181a26] border border-gray-800 rounded-xl p-5 space-y-4">
                            <h3 className="text-xs font-bold text-orange-400 uppercase tracking-widest border-b border-gray-850 pb-2">Active Tournament Seeding Commands</h3>
                            
                            {tournaments.map(t => {
                              const lobMatches = matches.filter(m => m.tournament_id === t.id);
                              return (
                                <div key={t.id} className="bg-[#11121d] border border-gray-850 p-4 rounded-lg">
                                  <div className="flex justify-between items-center border-b border-gray-800 pb-2 mb-3">
                                    <div>
                                      <h4 className="font-bold uppercase text-[12px] italic text-orange-500">{t.title}</h4>
                                      <span className="text-[10px] text-gray-500">{t.slots_taken} / {t.max_slots} Slots filled</span>
                                    </div>
                                    
                                    {t.status === 'open' ? (
                                      <button 
                                        onClick={() => handleGenerateBracketsMock(t.id)}
                                        className="bg-indigo-600 hover:bg-indigo-700 text-[10px] font-bold py-1.5 px-3 rounded uppercase tracking-wide"
                                      >
                                        Seed Brackets Node
                                      </button>
                                    ) : (
                                      <span className="bg-emerald-500/10 border border-emerald-500/20 text-emerald-400 text-[10px] font-bold px-2 py-1 rounded uppercase">Seeded & Live</span>
                                    )}
                                  </div>

                                  {/* Matches controls */}
                                  {lobMatches.length > 0 && (
                                    <div className="space-y-3">
                                      {lobMatches.map(m => (
                                        <div key={m.id} className="bg-[#171926] p-3 rounded-lg border border-gray-850 grid grid-cols-1 md:grid-cols-2 gap-3">
                                          
                                          {/* Set custom room */}
                                          <div className="bg-[#11121d] p-2.5 rounded text-[10px] space-y-2">
                                            <span className="font-bold text-gray-500 block uppercase">Match #{m.id} Room Key Details</span>
                                            <div className="grid grid-cols-2 gap-1.5">
                                              <input type="text" placeholder="Room ID" defaultValue={m.room_id} className="bg-[#1a1c29] border border-gray-800 rounded p-1 text-[9px]" id={`rId-${m.id}`} />
                                              <input type="text" placeholder="Password" defaultValue={m.room_password} className="bg-[#1a1c29] border border-gray-800 rounded p-1 text-[9px]" id={`rPass-${m.id}`} />
                                            </div>
                                            <button 
                                              onClick={() => {
                                                const rId = (document.getElementById(`rId-${m.id}`) as HTMLInputElement).value;
                                                const rPass = (document.getElementById(`rPass-${m.id}`) as HTMLInputElement).value;
                                                handleUpdateRoomMock(m.id, rId, rPass);
                                              }}
                                              className="bg-gray-800 hover:bg-orange-500 hover:text-white px-2 py-1.5 w-full rounded text-[9px] uppercase font-bold transition-all"
                                            >
                                              Save Room Details
                                            </button>
                                          </div>

                                          {/* Settle match outcome */}
                                          <div className="bg-[#11121d] p-2.5 rounded text-[10px] space-y-2 flex flex-col justify-between">
                                            <div>
                                              <span className="font-bold text-red-500 block uppercase">Resolve match outcome</span>
                                              <div className="flex gap-1.5 mt-1">
                                                <select className="bg-[#1a1c29] border border-gray-800 rounded p-1 text-[9px] flex-grow" id={`winner-${m.id}`}>
                                                  <option value="">Winner</option>
                                                  {m.player_1 && <option value={m.player_1.id}>{m.player_1.username}</option>}
                                                  {m.player_2 && <option value={m.player_2.id}>{m.player_2.username}</option>}
                                                </select>
                                                <input type="text" placeholder="Score (e.g. 7-3)" className="bg-[#1a1c29] border border-gray-800 rounded p-1 text-[9px]" id={`score-${m.id}`} />
                                              </div>
                                            </div>
                                            
                                            {m.status === 'pending' ? (
                                              <button 
                                                onClick={() => {
                                                  const wId = parseInt((document.getElementById(`winner-${m.id}`) as HTMLSelectElement).value);
                                                  const score = (document.getElementById(`score-${m.id}`) as HTMLInputElement).value;
                                                  if (wId && score) {
                                                    handleResolveMatchMock(m.id, wId, score);
                                                  } else {
                                                    setSimAlert({ message: 'Input required: Choose a winner and record the final score.', status: 'error' });
                                                  }
                                                }}
                                                className="bg-orange-500 hover:bg-orange-600 text-white rounded py-1 w-full text-[9px] font-bold uppercase"
                                              >
                                                Resolve Battle
                                              </button>
                                            ) : (
                                              <div className="bg-emerald-500/10 p-1.5 rounded text-center border border-emerald-500/20 text-emerald-400 font-bold uppercase tracking-wider">
                                                Settle Winner: {m.winner_id === m.player_1?.id ? m.player_1?.username : m.player_2?.username} ({m.score})
                                              </div>
                                            )}
                                          </div>

                                        </div>
                                      ))}
                                    </div>
                                  )}
                                </div>
                              );
                            })}
                          </div>

                        </div>
                      )}
                    </div>
                  )}

                  {/* ========================================================== */}
                  {/* SIMULATOR: ADMIN PAYOUTS (admin/withdrawals.php)           */}
                  {/* ========================================================== */}
                  {simPage === 'admin_withdrawals' && (
                    <div className="space-y-6">
                      {activeUser.role !== 'admin' ? (
                        <div className="bg-red-500/10 border border-red-500/30 p-8 text-center rounded-2xl max-w-md mx-auto">
                          <ShieldAlert className="h-12 w-12 text-red-500 mx-auto animate-bounce mb-3" />
                          <h3 className="text-lg font-black uppercase text-red-500">Access Denied: HTTP 403</h3>
                        </div>
                      ) : (
                        <div className="space-y-4">
                          <div className="flex justify-between items-center border-b border-gray-850 pb-2">
                            <div>
                              <h2 className="text-lg font-black uppercase italic text-orange-400">Payout claims dispatcher</h2>
                              <p className="text-xs text-gray-500">Approve or audit user withdrawal requests.</p>
                            </div>
                          </div>

                          <div className="bg-[#181a26] border border-gray-800 rounded-xl overflow-hidden">
                            <table className="w-full text-left text-xs">
                              <thead className="bg-[#11121d] text-gray-500 font-bold uppercase border-b border-gray-850">
                                <tr>
                                  <th className="py-3 px-4">Claim ID</th>
                                  <th className="py-3 px-4">User</th>
                                  <th className="py-3 px-4">Cash Amount</th>
                                  <th className="py-3 px-4">Method</th>
                                  <th className="py-3 px-4">Account Reference</th>
                                  <th className="py-3 px-4">Status</th>
                                  <th className="py-3 px-4 text-right">Coordinate Action</th>
                                </tr>
                              </thead>
                              <tbody className="divide-y divide-gray-850">
                                {withdrawals.map(w => (
                                  <tr key={w.id} className="hover:bg-orange-500/5 transition-all">
                                    <td className="py-3 px-4 text-gray-500 font-mono">#WD-{w.id}</td>
                                    <td className="py-3 px-4 font-bold text-gray-200">{w.username}</td>
                                    <td className="py-3 px-4 font-extrabold text-red-400 font-mono">${w.amount.toFixed(2)}</td>
                                    <td className="py-3 px-4 font-bold uppercase text-gray-300 font-mono text-[10px]">{w.payment_method}</td>
                                    <td className="py-3 px-4 text-gray-400 max-w-xs truncate font-mono text-[11px]">{w.payment_details}</td>
                                    <td className="py-3 px-4">
                                      <span className={`px-2 py-0.5 rounded-full text-[9px] uppercase font-bold border ${w.status === 'pending' ? 'bg-red-500/10 text-red-400 border-red-500/20 animate-pulse' : 'bg-emerald-500/10 text-emerald-400 border-emerald-500/10'}`}>{w.status}</span>
                                    </td>
                                    <td className="py-3 px-4 text-right">
                                      {w.status === 'pending' ? (
                                        <button 
                                          onClick={() => handleApproveWithdrawalMock(w.id)}
                                          className="bg-orange-500 hover:bg-orange-600 text-white font-extrabold text-[10px] py-1.5 px-3 rounded uppercase transition-all shadow shadow-orange-500/15"
                                        >
                                          Disburse payment
                                        </button>
                                      ) : (
                                        <span className="text-[10px] text-gray-600 italic">Disbursed ✓</span>
                                      )}
                                    </td>
                                  </tr>
                                ))}
                              </tbody>
                            </table>
                          </div>
                        </div>
                      )}
                    </div>
                  )}

                </div>

                {/* Simulator device Footer summary */}
                <div className="bg-[#121420] px-6 py-4 border-t border-gray-850 flex flex-col sm:flex-row justify-between items-center text-xs text-gray-500 gap-3">
                  <span>Current Character perspective balance: <strong className="text-orange-500 font-mono">${activeUser.balance.toFixed(2)}</strong></span>
                  <div className="flex gap-4">
                    <span>MySQL: <strong className="text-emerald-400">PDO Driver Running</strong></span>
                    <span>Session: <strong className="text-emerald-400">Authenticated</strong></span>
                  </div>
                </div>

              </div>
            </div>

          </div>
        )}

        {/* ========================================================== */}
        {/* 2. PHP SOURCE EXPLORER TAB                                 */}
        {/* ========================================================== */}
        {activeTab === 'explorer' && (
          <div className="p-6 flex flex-col md:flex-row gap-6 flex-grow">
            
            {/* Sidebar directory list */}
            <div className="w-full md:w-80 flex-shrink-0 space-y-4">
              <div className="bg-[#121420] border border-gray-850 rounded-xl p-4">
                <h3 className="text-xs font-black text-gray-500 uppercase tracking-widest pl-1 mb-3">Workspace Folders</h3>
                
                {/* Category filters */}
                <div className="flex flex-wrap gap-1 mb-4">
                  {(['all', 'config', 'controllers', 'models', 'public', 'admin'] as const).map(cat => (
                    <button
                      key={cat}
                      onClick={() => setSelectedCategory(cat)}
                      className={`text-[10px] font-bold px-2 py-1 rounded uppercase border ${selectedCategory === cat ? 'bg-orange-500/15 border-orange-500/30 text-orange-400' : 'bg-gray-850 border-gray-800 text-gray-400 hover:text-white'}`}
                    >
                      {cat}
                    </button>
                  ))}
                </div>

                {/* Files listing */}
                <div className="space-y-1.5 max-h-[430px] overflow-y-auto pr-1">
                  {filteredFiles.map(file => {
                    const isSelected = selectedSource.path === file.path;
                    return (
                      <button
                        key={file.path}
                        onClick={() => setSelectedSource(file)}
                        className={`w-full text-left p-2.5 rounded-lg border text-xs font-semibold flex items-center justify-between transition-all ${isSelected ? 'bg-orange-500/10 border-orange-500/35 text-orange-400 shadow shadow-orange-500/5' : 'bg-gray-850/60 border-gray-800 text-gray-400 hover:border-gray-800 hover:text-white'}`}
                      >
                        <div>
                          <span className="block font-mono text-gray-200 text-[11px]">{file.name}</span>
                          <span className="text-[9px] text-gray-500 font-mono">{file.path}</span>
                        </div>
                        <span className="text-[9px] uppercase font-mono px-1.5 py-0.5 bg-gray-900 rounded-md text-gray-500 border border-gray-850">{file.category}</span>
                      </button>
                    );
                  })}
                </div>
              </div>

              {/* Source properties and descriptions */}
              <div className="bg-[#121420] border border-gray-850 rounded-xl p-5 space-y-3">
                <div className="flex items-center gap-1.5 text-orange-400 font-bold uppercase text-[11px] tracking-widest leading-none">
                  <ShieldCheck className="h-4 w-4" />
                  <span>Security Mechanism Profile</span>
                </div>
                <p className="text-xs text-gray-400 leading-relaxed">{selectedSource.securityFocus}</p>
                <div className="bg-gray-950/60 p-3 rounded border border-gray-850 flex items-center justify-center gap-2">
                  <Lock className="h-4 w-4 text-orange-500" />
                  <span className="text-[10px] text-orange-500/80 font-black tracking-wide uppercase">STRICT SQL INJECTION IMMUNITIVE</span>
                </div>
              </div>
            </div>

            {/* Source Display panel */}
            <div className="flex-grow flex flex-col justify-between bg-[#121420] border border-gray-850 rounded-2xl p-6 relative overflow-hidden">
              <div className="absolute right-6 top-6 flex items-center gap-2 z-10">
                <button
                  onClick={handleCopyCode}
                  className="bg-gray-850 hover:bg-orange-500 hover:text-white border border-gray-800 text-gray-400 text-xs px-3.5 py-2 rounded-lg font-bold transition-all flex items-center gap-1.5 shadow"
                >
                  {copiedCode ? <Check className="h-4 w-4 text-emerald-400" /> : <Copy className="h-4 w-4" />}
                  {copiedCode ? 'Source Copied' : 'Copy Source Code'}
                </button>
              </div>

              <div className="mb-4">
                <span className="text-[9px] uppercase bg-orange-500/10 border border-orange-500/20 text-orange-400 font-bold px-2.5 py-1 rounded-full">SOURCE VIEWER</span>
                <h2 className="text-xl font-bold tracking-wide italic uppercase mt-2 text-white font-mono">{selectedSource.name}</h2>
                <p className="text-xs text-gray-500 mt-1">Physical Path: <strong className="text-gray-400 font-mono font-medium">/{selectedSource.path}</strong></p>
              </div>

              <div className="bg-gray-950 rounded-xl p-5 border border-gray-850 flex-grow font-mono text-xs overflow-auto max-h-[440px] tracking-normal leading-relaxed text-emerald-500">
                <pre>{selectedSource.code}</pre>
              </div>
            </div>

          </div>
        )}

        {/* ========================================================== */}
        {/* 3. DATABASE SCHEMA TAB                                     */}
        {/* ========================================================== */}
        {activeTab === 'db' && (
          <div className="p-6 grid grid-cols-1 md:grid-cols-3 gap-6 flex-grow">
            
            {/* Database schema explanations */}
            <div className="space-y-4">
              <div className="bg-[#121420] border border-gray-850 rounded-xl p-5 space-y-4">
                <h3 className="text-xs font-black text-orange-500 uppercase tracking-widest mb-2 flex items-center gap-1.5"><Database className="h-4 w-4" /> MySQL Relational Blueprint</h3>
                <p className="text-xs text-gray-400 leading-relaxed">The schema utilizes professional relational integrity indices alongside robust datatype limitations to guarantee consistent queries flow.</p>
                
                <div className="space-y-3.5 border-t border-gray-850 pt-4">
                  <div className="flex items-start gap-3">
                    <div className="bg-orange-500/10 border border-orange-500/20 text-orange-400 p-2 rounded text-sm font-bold font-mono">1</div>
                    <div>
                      <h4 className="text-xs font-bold text-gray-300">InnoDB Transactional Engine</h4>
                      <p className="text-[11px] text-gray-500 mt-0.5">Locks tables and rows dynamically, executing atomic transactions and rollback routines on error triggers.</p>
                    </div>
                  </div>
                  <div className="flex items-start gap-3">
                    <div className="bg-orange-500/10 border border-orange-500/20 text-orange-400 p-2 rounded text-sm font-bold font-mono">2</div>
                    <div>
                      <h4 className="text-xs font-bold text-gray-300">Foreign Key Relations</h4>
                      <p className="text-[11px] text-gray-500 mt-0.5">Enforces cascading rules that maintain user, tournament, participant, match balance constraints and remove stale associations.</p>
                    </div>
                  </div>
                  <div className="flex items-start gap-3">
                    <div className="bg-orange-500/10 border border-orange-500/20 text-orange-400 p-2 rounded text-sm font-bold font-mono">3</div>
                    <div>
                      <h4 className="text-xs font-bold text-gray-300">Robust Datatype Checks</h4>
                      <p className="text-[11px] text-gray-500 mt-0.5">Decimals ensure highly precise wallet financial mutations, preventing float rounding vulnerabilities.</p>
                    </div>
                  </div>
                </div>
              </div>

              <div className="bg-orange-500/5 border border-orange-500/10 rounded-xl p-5 text-xs text-gray-450 leading-relaxed">
                <h4 className="font-bold text-orange-400 uppercase flex items-center gap-2 mb-1.5"><ShieldCheck className="h-4 w-4" /> DUAL MUTATION DEFENSE</h4>
                All participant and financial entries run through selective `FOR UPDATE` transaction wrappers. This guarantees that duplicate entries or negative currency mutations are caught.
              </div>
            </div>

            {/* SQL Display panel */}
            <div className="md:col-span-2 flex flex-col bg-[#121420] border border-gray-850 rounded-2xl p-6 relative overflow-hidden">
              <div className="absolute right-6 top-6">
                <button
                  onClick={handleCopySchema}
                  className="bg-gray-850 hover:bg-orange-500 hover:text-white border border-gray-800 text-gray-400 text-xs px-3.5 py-2 rounded-lg font-bold transition-all flex items-center gap-1.5 shadow"
                >
                  {copiedSchema ? <Check className="h-4 w-4 text-emerald-400" /> : <Copy className="h-4 w-4" />}
                  {copiedSchema ? 'Schema Copied' : 'Copy SQL Schema'}
                </button>
              </div>

              <div className="mb-4">
                <span className="text-[9px] uppercase bg-orange-500/10 border border-orange-500/20 text-orange-400 font-bold px-2.5 py-1 rounded-full">MYSQL CREATE SCRIPTS</span>
                <h2 className="text-xl font-bold tracking-wide italic uppercase mt-2 text-white font-mono">booyah_arena.sql</h2>
                <p className="text-xs text-gray-500 mt-1">Import these tables into your MySQL database server for immediate operation setup.</p>
              </div>

              <div className="bg-gray-950 rounded-xl p-5 border border-gray-850 flex-grow font-mono text-xs overflow-auto max-h-[430px] tracking-normal leading-relaxed text-orange-400">
                <pre>{MySqlSchema}</pre>
              </div>
            </div>

          </div>
        )}

      </main>

      {/* FOOTER RAILS */}
      <footer id="app-global-footer" className="bg-[#121420] border-t border-gray-850/60 py-5 px-6 flex flex-col md:flex-row justify-between items-center text-xs text-gray-500 gap-4">
        <span>© 2026 Free Fire Booyah Battle Arena. Constructed with pure eSports compliance.</span>
        <div className="flex gap-4">
          <span className="hover:text-gray-400 flex items-center gap-1"><ShieldCheck className="h-3.5 w-3.5 text-orange-500" /> SQL Injection Protected</span>
          <span className="hover:text-gray-400 flex items-center gap-1"><Lock className="h-3.5 w-3.5 text-orange-500" /> Session Cleansed</span>
        </div>
      </footer>

    </div>
  );
}
